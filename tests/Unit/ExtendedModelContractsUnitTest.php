<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\{Ankieta,Grupastudenta,Kierunek,Literatura,Wydzial};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ExtendedModelContractsUnitTest extends TestCase
{
    public static function modelContracts(): array
    {
        return [
            'survey' => [Ankieta::class, 'ankieta', 'idAnkieta', ['temat','opis','link']],
            'student group' => [Grupastudenta::class, 'grupastudenta', 'idGrupaStudenta', ['nazwaGrupy','typGrupy','Kierunek_idKierunek']],
            'degree program' => [Kierunek::class, 'kierunek', 'idKierunek', ['nazwa','Wydzial_idWydzial']],
            'syllabus reading' => [Literatura::class, 'literatura', 'idLiteratura', ['nazwa','opis','Sylabus_idSylabus']],
            'faculty' => [Wydzial::class, 'wydzial', 'idWydzial', ['nazwa']],
        ];
    }

    #[DataProvider('modelContracts')]
    public function test_db_metadata_and_mass_assignment(
        string $class, string $table, string $key, array $fields
    ): void {
        $model = new $class();
        self::assertSame($table, $model->getTable());
        self::assertSame($key, $model->getKeyName());
        self::assertFalse($model->usesTimestamps());
        foreach ($fields as $field) self::assertContains($field, $model->getFillable());
    }
}
