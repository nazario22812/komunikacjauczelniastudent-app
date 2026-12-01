<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\{Budynek, Komunikat, Kurs, Ocena, Planzajec, Platnosc, Plik, Podanie, Pracownikdziekanatu, Prowadzacy, Przedmiot, Rezerwacja, Sala, Student, Sylabus, User, Zadanie, Zajecie};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Tests model mapping without making SQL requests. */
final class DomainModelUnitTest extends TestCase
{
    public static function modelMapping(): array
    {
        return [
            'user' => [User::class, 'user', 'idUser'],
            'student' => [Student::class, 'student', 'idStudent'],
            'teacher' => [Prowadzacy::class, 'prowadzacy', 'idProwadzacy'],
            'dean' => [Pracownikdziekanatu::class, 'pracownikdziekanatu', 'idPracownikDziekanatu'],
            'course' => [Kurs::class, 'kurs', 'idkurs'],
            'assignment' => [Zadanie::class, 'zadanie', 'idZadanie'],
            'grade' => [Ocena::class, 'ocena', 'idOcena'],
            'petition' => [Podanie::class, 'podanie', 'idPodanie'],
            'payment' => [Platnosc::class, 'platnosc', 'idPlatnosc'],
            'reservation' => [Rezerwacja::class, 'rezerwacja', 'idRezerwacja'],
            'room' => [Sala::class, 'sala', 'idSala'],
            'building' => [Budynek::class, 'budynek', 'idBudynek'],
            'schedule' => [Planzajec::class, 'planzajec', 'idPlanZajec'],
            'class' => [Zajecie::class, 'zajęcie', 'idZajęcie'],
            'subject' => [Przedmiot::class, 'przedmiot', 'idPrzedmiot'],
            'syllabus' => [Sylabus::class, 'sylabus', 'idSylabus'],
            'file' => [Plik::class, 'plik', 'idPlik'],
            'announcement' => [Komunikat::class, 'komunikat', 'idKomunikat'],
        ];
    }

    #[DataProvider('modelMapping')]
    public function test_model_database_mapping(string $class, string $table, string $primaryKey): void
    {
        $model = new $class();
        $this->assertSame($table, $model->getTable());
        $this->assertSame($primaryKey, $model->getKeyName());
        $this->assertFalse($model->usesTimestamps());
    }

    public static function permittedFields(): array
    {
        return [
            'student data' => [Student::class, ['index','semester','User_idUser','Kierunek_idKierunek']],
            'teacher identity' => [Prowadzacy::class, ['TytulNaukowy','User_idUser']],
            'course enrollment' => [Kurs::class, ['nazwa','kod','Prowadzacy_idProwadzacy','Kierunek_idKierunek']],
            'assignment' => [Zadanie::class, ['nazwaZadania','TerminOddania','kurs_idkurs']],
            'grades' => [Ocena::class, ['skalaOceny','czyKoncowa','idStudent','idPrzedmiot','Zadanie_idZadanie']],
            'petition' => [Podanie::class, ['temat','tresc','autor','status','odpowiedz']],
            'payment' => [Platnosc::class, ['kwota','termin','czyOplacone','Student_idStudent']],
            'reservation' => [Rezerwacja::class, ['data','GodzinaRozpoczecia','GodzinaZakonczenia','statusRezerwacji','Sala_idSala']],
            'room' => [Sala::class, ['numerSali','Budynek_idBudynek']],
            'building map location' => [Budynek::class, ['nazwa','szerokosc','dlugosc']],
            'schedule' => [Planzajec::class, ['rok','Semester','GrupaStudenta_idGrupaStudenta']],
            'class times' => [Zajecie::class, ['DzienTygodnia','Parzystosc','Sala_idSala']],
            'subject' => [Przedmiot::class, ['nazwa','punktyECTS']],
            'syllabus' => [Sylabus::class, ['czyEgzamin','Przedmiot_idPrzedmiot']],
            'file metadata' => [Plik::class, ['nazwa','typ','rozmiar','Podanie_idPodanie','Zadanie_idZadanie']],
            'announcement' => [Komunikat::class, ['temat','tresc','czyOgloszenie']],
        ];
    }

    #[DataProvider('permittedFields')]
    public function test_model_allows_required_fields(string $class, array $fields): void
    {
        $fillable = (new $class())->getFillable();
        foreach ($fields as $field) {
            $this->assertContains($field, $fillable, "$class should allow $field");
        }
    }

    public function test_user_password_is_hidden_from_serialized_data(): void
    {
        $user = new User(['name' => 'Tester', 'password' => 'not-a-real-password']);
        $data = $user->toArray();
        $this->assertArrayHasKey('name', $data);
        $this->assertArrayNotHasKey('password', $data);
    }

    public function test_course_code_is_stored_without_implicit_changes(): void
    {
        $course = new Kurs(['kod' => 'ABC123', 'nazwa' => 'Test']);
        $this->assertSame('ABC123', $course->kod);
        $this->assertSame('Test', $course->nazwa);
    }

    public function test_petition_status_can_be_updated_on_model_in_memory(): void
    {
        $petition = new Podanie(['status' => 'Oczekujące']);
        $petition->status = 'Zaakceptowane';
        $this->assertSame('Zaakceptowane', $petition->status);
        $this->assertTrue($petition->isDirty('status'));
    }
}
