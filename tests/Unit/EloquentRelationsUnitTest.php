<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\{Budynek, Kurs, Ocena, Plik, Podanie, Pracownikdziekanatu, Prowadzacy, Przedmiot, Rezerwacja, Sala, Student, Sylabus, User, Zadanie, Zajecie};
use Illuminate\Database\Eloquent\Relations\{BelongsTo, BelongsToMany, HasMany, HasOne};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Relationship wiring is checked without fetching rows from the DB. */
final class EloquentRelationsUnitTest extends TestCase
{
    public static function directRelations(): array
    {
        // Model, relation method, type, related model, foreign-key column
        return [
            'student -> user' => [Student::class, 'user', BelongsTo::class, User::class, 'User_idUser'],
            'teacher -> user' => [Prowadzacy::class, 'user', BelongsTo::class, User::class, 'User_idUser'],
            'dean -> user' => [Pracownikdziekanatu::class, 'user', BelongsTo::class, User::class, 'User_idUser'],
            'course -> teacher' => [Kurs::class, 'prowadzacy', BelongsTo::class, Prowadzacy::class, 'Prowadzacy_idProwadzacy'],
            'course -> subject' => [Kurs::class, 'przedmiot', BelongsTo::class, Przedmiot::class, 'Przedmiot_idPrzedmiot'],
            'assignment -> course' => [Zadanie::class, 'kurs', BelongsTo::class, Kurs::class, 'kurs_idkurs'],
            'grade -> student' => [Ocena::class, 'student', BelongsTo::class, Student::class, 'idStudent'],
            'grade -> task' => [Ocena::class, 'zadanie', BelongsTo::class, Zadanie::class, 'Zadanie_idZadanie'],
            'petition -> author' => [Podanie::class, 'user', BelongsTo::class, User::class, 'autor'],
            'payment -> student' => [\App\Models\Platnosc::class, 'student', BelongsTo::class, Student::class, 'Student_idStudent'],
            'reservation -> teacher' => [Rezerwacja::class, 'prowadzacy', BelongsTo::class, Prowadzacy::class, 'Prowadzacy_idProwadzacy'],
            'room -> building' => [Sala::class, 'budynek', BelongsTo::class, Budynek::class, 'Budynek_idBudynek'],
            'file -> petition' => [Plik::class, 'podanie', BelongsTo::class, Podanie::class, 'Podanie_idPodanie'],
            'file -> assignment' => [Plik::class, 'zadanie', BelongsTo::class, Zadanie::class, 'Zadanie_idZadanie'],
            'syllabus -> subject' => [Sylabus::class, 'przedmiot', BelongsTo::class, Przedmiot::class, 'Przedmiot_idPrzedmiot'],
            'student -> grades' => [Student::class, 'ocena', HasMany::class, Ocena::class, 'idStudent'],
            'student -> payments' => [Student::class, 'platnosc', HasMany::class, \App\Models\Platnosc::class, 'Student_idStudent'],
            'teacher -> courses' => [Prowadzacy::class, 'kurs', HasMany::class, Kurs::class, 'Prowadzacy_idProwadzacy'],
            'course -> assignments' => [Kurs::class, 'zadanie', HasMany::class, Zadanie::class, 'kurs_idkurs'],
            'petition -> files' => [Podanie::class, 'plik', HasMany::class, Plik::class, 'Podanie_idPodanie'],
            'building -> rooms' => [Budynek::class, 'sala', HasMany::class, Sala::class, 'Budynek_idBudynek'],
            'subject -> syllabus' => [Przedmiot::class, 'sylabus', HasOne::class, Sylabus::class, 'Przedmiot_idPrzedmiot'],
            'user -> student' => [User::class, 'student', HasOne::class, Student::class, 'User_idUser'],
            'user -> teacher' => [User::class, 'prowadzacy', HasOne::class, Prowadzacy::class, 'User_idUser'],
            'user -> dean' => [User::class, 'pracownikdziekanatu', HasOne::class, Pracownikdziekanatu::class, 'User_idUser'],
            'class -> reservations' => [Zajecie::class, 'rezerwacja', HasMany::class, Rezerwacja::class, 'Zajęcie_idZajęcie'],
        ];
    }

    #[DataProvider('directRelations')]
    public function test_model_relation_contract(string $class, string $method, string $type, string $related, string $foreignKey): void
    {
        $relation = (new $class())->$method();
        $this->assertInstanceOf($type, $relation);
        $this->assertInstanceOf($related, $relation->getRelated());
        $this->assertSame($foreignKey, $relation->getForeignKeyName());
    }

    public static function pivotRelations(): array
    {
        // Model, method, related model, table, pivot FK of model, pivot FK of related model
        return [
            'student -> courses' => [Student::class, 'kurs', Kurs::class, 'kurs_has_student', 'Student_idStudent', 'Kurs_idkurs'],
            'course -> students' => [Kurs::class, 'student', Student::class, 'kurs_has_student', 'Kurs_idkurs', 'Student_idStudent'],
            'student -> tasks' => [Student::class, 'zadanie', Zadanie::class, 'student_has_zadanie', 'Student_idStudent', 'Zadanie_idZadanie'],
            'task -> students' => [Zadanie::class, 'student', Student::class, 'student_has_zadanie', 'Zadanie_idZadanie', 'Student_idStudent'],
            'teacher -> classes' => [Prowadzacy::class, 'zajecie', Zajecie::class, 'prowadzacy_has_zajecie', 'Prowadzacy_idProwadzacy', 'Zajęcie_idZajęcie'],
            'class -> teachers' => [Zajecie::class, 'prowadzacy', Prowadzacy::class, 'prowadzacy_has_zajecie', 'Zajęcie_idZajęcie', 'Prowadzacy_idProwadzacy'],
        ];
    }

    #[DataProvider('pivotRelations')]
    public function test_many_to_many_keys(string $class, string $method, string $related, string $table, string $foreignPivot, string $relatedPivot): void
    {
        $relation = (new $class())->$method();
        $this->assertInstanceOf(BelongsToMany::class, $relation);
        $this->assertInstanceOf($related, $relation->getRelated());
        $this->assertSame($table, $relation->getTable());
        $this->assertSame($foreignPivot, $relation->getForeignPivotKeyName());
        $this->assertSame($relatedPivot, $relation->getRelatedPivotKeyName());
    }
}
