<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\{Ankieta,Budynek,Komunikat,Kurs,Ocena,Planzajec,Platnosc,Plik,Podanie,Pracownikdziekanatu,Prowadzacy,Przedmiot,Rezerwacja,Sala,Student,Sylabus,User,Zadanie,Zajecie};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Unit-level state transitions for real Eloquent models, with no save() calls. */
final class ModelStateAndSerializationUnitTest extends TestCase
{
    public static function cases(): array
    {
        return [
            'student semester' => [Student::class,'semester',3,4],
            'student ECTS' => [Student::class,'iloscPunktowEcts',90,120],
            'teacher title' => [Prowadzacy::class,'TytulNaukowy','mgr','dr'],
            'dean responsibility' => [Pracownikdziekanatu::class,'Odpowiedzialnosc','Finanse','Podania'],
            'course title' => [Kurs::class,'nazwa','Programowanie','Bazy danych'],
            'course code' => [Kurs::class,'kod','ABC123','XYZ987'],
            'task deadline' => [Zadanie::class,'TerminOddania','2026-10-01','2026-11-01'],
            'task marked' => [Zadanie::class,'CzyNaOcene',0,1],
            'grade amount' => [Ocena::class,'skalaOceny','3.0','4.5'],
            'grade final flag' => [Ocena::class,'czyKoncowa',0,1],
            'petition status' => [Podanie::class,'status','Wysłano','Zaakceptowane'],
            'petition answer' => [Podanie::class,'odpowiedz','-', 'Uznano'],
            'payment paid flag' => [Platnosc::class,'czyOplacone',0,1],
            'payment amount' => [Platnosc::class,'kwota',150,200],
            'reservation status' => [Rezerwacja::class,'statusRezerwacji','Wysłana','Zaakceptowana'],
            'reservation event type' => [Rezerwacja::class,'typWydarzenia','Egzamin','Konsultacje'],
            'room capacity' => [Sala::class,'Pojemnosc',30,40],
            'building name' => [Budynek::class,'nazwa','Budynek 1','Budynek 2'],
            'schedule semester' => [Planzajec::class,'Semester',1,2],
            'schedule year' => [Planzajec::class,'rok',2025,2026],
            'class week parity' => [Zajecie::class,'Parzystosc','TygodnieA','TygodnieB'],
            'subject ECTS' => [Przedmiot::class,'punktyECTS',3,5],
            'syllabus exam' => [Sylabus::class,'czyEgzamin',0,1],
            'file mime' => [Plik::class,'typ','application/pdf','image/png'],
            'file bytes' => [Plik::class,'rozmiar',100,200],
            'notice announcement' => [Komunikat::class,'czyOgloszenie',0,1],
            'survey URL' => [Ankieta::class,'link','https://example.org/a','https://example.org/b'],
            'user email' => [User::class,'email','a@example.org','b@example.org'],
        ];
    }

    #[DataProvider('cases')]
    public function test_in_memory_model_change_is_tracked(string $class, string $field, mixed $before, mixed $after): void
    {
        $model = new $class();
        $model->setRawAttributes([$field => $before], true);
        self::assertFalse($model->isDirty($field));
        $model->setAttribute($field, $after);
        self::assertTrue($model->isDirty($field));
        self::assertSame($after, $model->getAttribute($field));
    }

    public function test_password_is_not_in_public_user_array(): void
    {
        $user = new User(['name' => 'A', 'password' => 'sample-not-real-password']);
        self::assertArrayNotHasKey('password', $user->toArray());
        self::assertSame('sample-not-real-password', $user->getAttribute('password'));
    }

    public function test_only_fillable_course_attributes_are_assigned(): void
    {
        $course = new Kurs();
        $course->fill(['nazwa'=>'A','kod'=>'123456','Prowadzacy_idProwadzacy'=>7]);
        self::assertSame('A', $course->nazwa);
        self::assertSame('123456', $course->kod);
        self::assertSame(7, $course->Prowadzacy_idProwadzacy);
    }

    public function test_identifiers_are_taken_from_custom_keys(): void
    {
        $course = new Kurs(); $course->idkurs = 42;
        $task = new Zadanie(); $task->idZadanie = 19;
        self::assertSame(42, $course->getKey());
        self::assertSame(19, $task->getKey());
    }
}
