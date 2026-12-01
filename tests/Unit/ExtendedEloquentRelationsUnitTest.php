<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\{Ankieta,Budynek,Grupastudenta,Kierunek,Komunikat,Kurs,Literatura,Ocena,Planzajec,Platnosc,Plik,Podanie,Pracownikdziekanatu,Prowadzacy,Przedmiot,Rezerwacja,Sala,Student,Sylabus,User,Wydzial,Zadanie,Zajecie};
use Illuminate\Database\Eloquent\Relations\{BelongsTo,BelongsToMany,HasMany,HasOne};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Checks real Eloquent relation objects; no queries are executed. */
final class ExtendedEloquentRelationsUnitTest extends TestCase
{
    public static function simpleRelations(): array
    {
        return [
            'student->direction' => [Student::class,'kierunek',BelongsTo::class,Kierunek::class,'Kierunek_idKierunek'],
            'student->files' => [Student::class,'plik',HasMany::class,Plik::class,'Student_idStudent'],
            'teacher->reservations' => [Prowadzacy::class,'rezerwacja',HasMany::class,Rezerwacja::class,'Prowadzacy_idProwadzacy'],
            'dean->payments' => [Pracownikdziekanatu::class,'platnosc',HasMany::class,Platnosc::class,'PracownikDziekanatu_idPracownikDziekanatu'],
            'course->files' => [Kurs::class,'plik',HasMany::class,Plik::class,'Kurs_idkurs'],
            'course->direction' => [Kurs::class,'kierunek',BelongsTo::class,Kierunek::class,'Kierunek_idKierunek'],
            'task->grade' => [Zadanie::class,'ocena',HasOne::class,Ocena::class,'Zadanie_idZadanie'],
            'task->files' => [Zadanie::class,'plik',HasMany::class,Plik::class,'Zadanie_idZadanie'],
            'grade->subject' => [Ocena::class,'przedmiot',BelongsTo::class,Przedmiot::class,'idPrzedmiot'],
            'file->student' => [Plik::class,'student',BelongsTo::class,Student::class,'Student_idStudent'],
            'syllabus->reading' => [Sylabus::class,'literatura',HasMany::class,Literatura::class,'Sylabus_idSylabus'],
            'reading->syllabus' => [Literatura::class,'sylabus',BelongsTo::class,Sylabus::class,'Sylabus_idSylabus'],
            'room->building' => [Sala::class,'budynek',BelongsTo::class,Budynek::class,'Budynek_idBudynek'],
            'building->faculty' => [Budynek::class,'wydzial',BelongsTo::class,Wydzial::class,'Wydzial_idWydzial'],
            'faculty->buildings' => [Wydzial::class,'budynek',HasMany::class,Budynek::class,'Wydzial_idWydzial'],
            'faculty->directions' => [Wydzial::class,'kierunek',HasMany::class,Kierunek::class,'Wydzial_idWydzial'],
            'direction->faculty' => [Kierunek::class,'wydzial',BelongsTo::class,Wydzial::class,'Wydzial_idWydzial'],
            'direction->students' => [Kierunek::class,'student',HasMany::class,Student::class,'Kierunek_idKierunek'],
            'direction->courses' => [Kierunek::class,'kurs',HasMany::class,Kurs::class,'Kierunek_idKierunek'],
            'group->parent' => [Grupastudenta::class,'nadgrupa',BelongsTo::class,Grupastudenta::class,'id_nadgrupy'],
            'group->plan' => [Grupastudenta::class,'planzajec',HasOne::class,Planzajec::class,'GrupaStudenta_idGrupaStudenta'],
            'plan->group' => [Planzajec::class,'grupastudenta',BelongsTo::class,Grupastudenta::class,'GrupaStudenta_idGrupaStudenta'],
            'plan->lessons' => [Planzajec::class,'zajecie',HasMany::class,Zajecie::class,'PlanZajec_idPlanZajec'],
            'lesson->plan' => [Zajecie::class,'planzajec',BelongsTo::class,Planzajec::class,'PlanZajec_idPlanZajec'],
            'lesson->subject' => [Zajecie::class,'przedmiot',BelongsTo::class,Przedmiot::class,'Przedmiot_idPrzedmiot'],
            'subject->lessons' => [Przedmiot::class,'zajecie',HasMany::class,Zajecie::class,'Przedmiot_idPrzedmiot'],
            'subject->grades' => [Przedmiot::class,'ocena',HasMany::class,Ocena::class,'idPrzedmiot'],
            'subject->courses' => [Przedmiot::class,'kurs',HasMany::class,Kurs::class,'Przedmiot_idPrzedmiot'],
            'payment->dean' => [Platnosc::class,'pracownikdziekanatu',BelongsTo::class,Pracownikdziekanatu::class,'PracownikDziekanatu_idPracownikDziekanatu'],
        ];
    }

    #[DataProvider('simpleRelations')]
    public function test_relationship_type_and_foreign_key(string $class, string $method, string $type, string $related, string $foreignKey): void
    {
        $rel = (new $class())->$method();
        self::assertInstanceOf($type, $rel);
        self::assertInstanceOf($related, $rel->getRelated());
        self::assertSame($foreignKey, $rel->getForeignKeyName());
    }

    public static function manyToMany(): array
    {
        return [
            'user->notices' => [User::class,'komunikat',Komunikat::class,'user_has_komunikat','User_idUser','Komunikat_idKomunikat'],
            'notice->users' => [Komunikat::class,'user',User::class,'user_has_komunikat','Komunikat_idKomunikat','User_idUser'],
            'user->surveys' => [User::class,'ankieta',Ankieta::class,'user_has_ankieta','User_idUser','Ankieta_idAnkieta'],
            'survey->users' => [Ankieta::class,'user',User::class,'user_has_ankieta','Ankieta_idAnkieta','User_idUser'],
            'student->groups' => [Student::class,'grupastudenta',Grupastudenta::class,'grupastudenta_has_student','Student_idStudent','GrupaStudenta_idGrupaStudenta'],
            'group->students' => [Grupastudenta::class,'grupastudenta',Student::class,'grupastudenta_has_student','GrupaStudenta_idGrupaStudenta','Student_idStudent'],
        ];
    }

    #[DataProvider('manyToMany')]
    public function test_pivot_keys(string $class, string $method, string $related, string $table, string $foreign, string $other): void
    {
        $rel = (new $class())->$method();
        self::assertInstanceOf(BelongsToMany::class, $rel);
        self::assertInstanceOf($related, $rel->getRelated());
        self::assertSame($table, $rel->getTable());
        self::assertSame($foreign, $rel->getForeignPivotKeyName());
        self::assertSame($other, $rel->getRelatedPivotKeyName());
    }
}
