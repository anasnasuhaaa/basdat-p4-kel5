<?php

declare(strict_types=1);

namespace Farmtech\Services;

use Farmtech\Core\DatabaseContext;
use Farmtech\Core\HttpException;
use Farmtech\Core\Validator;
use Farmtech\Repositories\PopulationRepository;
use Farmtech\Repositories\SectionRepository;
use PDO;
use PDOException;

final class PopulationService
{
    public const MUTATION_FIELDS = [
        'tanggal' => ['label' => 'Tanggal mutasi', 'type' => 'date', 'required' => true],
        'jenis_mutasi' => ['label' => 'Jenis mutasi', 'type' => 'select', 'required' => true, 'options' => [
            'KEMATIAN' => 'Kematian', 'PENJUALAN' => 'Penjualan', 'PEMINDAHAN' => 'Pemindahan', 'AFKIR' => 'Afkir',
        ]],
        'jumlah' => ['label' => 'Jumlah (ekor)', 'type' => 'number', 'scale' => 0, 'digits' => 10, 'positive' => true, 'required' => true],
        'keterangan' => ['label' => 'Keterangan', 'type' => 'textarea', 'required' => false],
    ];
    public const MOVEMENT_FIELDS = [
        'id_kandang' => ['label' => 'Kandang tujuan', 'type' => 'select', 'source' => 'kandang', 'required' => true],
    ];

    public function __construct(
        private readonly DatabaseContext $database,
        private readonly PopulationRepository $population,
        private readonly SectionRepository $sections,
    ) {
    }

    public function detail(array $user, string $id, int $page): array
    {
        if (!Validator::uuid($id)) {
            throw new HttpException(404, 'Kelompok ternak tidak ditemukan.');
        }
        return $this->database->forUser($user['id_pengguna'], function (PDO $db) use ($user, $id, $page): array {
            $cohort = $this->population->cohort($db, $id);
            if ($cohort === null) {
                throw new HttpException(404, 'Kelompok ternak tidak ditemukan.');
            }
            return [
                'cohort' => $cohort,
                'options' => $user['role'] === 'Administrator' ? ['kandang' => $this->sections->options($db, 'kandang')] : [],
            ] + $this->population->mutations($db, $id, $page);
        });
    }

    public function save(array $user, string $id, string $action, array $input): void
    {
        $move = $action === 'move';
        if (!$move && $action !== 'mutation') {
            throw new HttpException(404, 'Operasi tidak tersedia.');
        }
        if (!Validator::uuid($id)) {
            throw new HttpException(404, 'Kelompok ternak tidak ditemukan.');
        }
        if ($user['role'] === 'Pemilik' || ($move && $user['role'] !== 'Administrator')) {
            throw new HttpException(403, 'Peran Anda tidak memiliki izin untuk operasi ini.');
        }
        [$values, $errors] = Validator::fields($move ? self::MOVEMENT_FIELDS : self::MUTATION_FIELDS, $input);
        if ($errors !== []) {
            throw new OperationError('Periksa kolom yang ditandai.', $errors);
        }
        try {
            $this->database->forUser($user['id_pengguna'], function (PDO $db) use ($move, $id, $values): void {
                $this->sections->call($db, $move ? 'move_population' : 'add_population_mutation', [$id, ...array_values($values)]);
            }, false);
        } catch (PDOException $error) {
            throw OperationError::fromDatabase($error);
        }
    }
}
