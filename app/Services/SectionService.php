<?php

declare(strict_types=1);

namespace Farmtech\Services;

use Farmtech\Core\DatabaseContext;
use Farmtech\Core\HttpException;
use Farmtech\Core\Validator;
use Farmtech\Repositories\SectionRepository;
use Farmtech\Repositories\FinanceRepository;
use PDO;
use PDOException;

final class SectionService
{
    public function __construct(
        private readonly DatabaseContext $database,
        private readonly SectionRepository $repository,
        private readonly FinanceRepository $finance,
    ) {
    }

    public function listing(string $userId, string $module, array $section, array $filters, bool $canWrite): array
    {
        return $this->database->forUser($userId, function (PDO $db) use ($module, $section, $filters, $canWrite): array {
            $data = $this->repository->page($db, $section, $filters);
            $fields = $canWrite ? [...($section['fields'] ?? []), ...($section['detailFields'] ?? [])] : [];
            if (isset($section['filter'])) {
                $fields[] = $section['filter'][1];
            }
            $options = [];
            foreach (array_unique(array_column($fields, 'source')) as $source) {
                $options[$source] = $this->repository->options($db, $source);
            }
            $data['options'] = $options;
            $data['details'] = $this->repository->details($db, $section, $data['rows']);
            $data['overview'] = $this->repository->overview($db, $module);
            if ($module === 'keuangan' && $section['id'] === 'id_transaksi') {
                $data['financeTotals'] = $this->finance->totals($db, $filters['from'], $filters['to'], $filters['filter'], $filters['q']);
            }
            return $data;
        });
    }

    public function canWrite(array $section, string $role): bool
    {
        return isset($section['fields']) && (
            $role === 'Administrator' || ($role === 'ABK' && !isset($section['master']) && empty($section['adminOnly']))
        );
    }

    public function filters(array $section, array $query): array
    {
        $from = isset($section['date']) && Validator::date($query['from']) ? $query['from'] : '';
        $to = isset($section['date']) && Validator::date($query['to']) ? $query['to'] : '';
        $filter = $query['filter'];
        $descriptor = $section['filter'][1] ?? [];
        $validFilter = isset($descriptor['options']) ? isset($descriptor['options'][$filter]) : Validator::uuid($filter);
        $warning = (($query['from'] !== '' && $from === '') || ($query['to'] !== '' && $to === ''))
            ? 'Tanggal filter tidak valid.'
            : null;
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
            $warning = 'Urutan tanggal disesuaikan agar tanggal awal lebih dulu.';
        }
        return [
            'q' => mb_substr(trim($query['q']), 0, 120), 'from' => $from, 'to' => $to,
            'filter' => $validFilter ? $filter : '',
            'page' => ctype_digit($query['page']) ? max(1, (int) $query['page']) : 1, 'warning' => $warning,
        ];
    }

    public function save(array $user, array $section, string $action, string $id, array $input): void
    {
        $master = isset($section['master']);
        if (!in_array($action, ['create', 'edit', 'delete', 'cancel'], true)
            || ($action === 'edit' && !$master && !isset($section['edit']))
            || ($action === 'delete' && !$master)
            || ($action === 'cancel' && !isset($section['cancel']))) {
            throw new HttpException(404, 'Operasi tidak tersedia.');
        }
        if (!$this->canWrite($section, $user['role']) || ($action === 'cancel' && $user['role'] !== 'Administrator')) {
            throw new HttpException(403, 'Peran Anda tidak memiliki izin untuk operasi ini.');
        }
        if ($action !== 'create' && !Validator::uuid($id)) {
            throw new OperationError('Pilih data yang valid.');
        }

        $values = [];
        if ($action === 'create' || $action === 'edit') {
            [$values, $errors] = Validator::fields($section['fields'], $input);
            [$details, $detailErrors] = $this->validateDetails($section['detailFields'] ?? [], $input['_details'] ?? null);
            if ($errors !== [] || $detailErrors !== []) {
                throw new OperationError('Periksa kolom yang ditandai.', $errors, $detailErrors);
            }
            if ($details !== []) {
                $values['_details'] = json_encode($details, JSON_THROW_ON_ERROR);
            }
        }

        try {
            $this->database->forUser($user['id_pengguna'], function (PDO $db) use ($section, $action, $id, $values, $master): void {
                if ($action === 'cancel') {
                    $this->repository->call($db, 'cancel_operation', [$section['cancel'], $id]);
                } elseif ($master) {
                    if (!$this->repository->saveMaster($db, $section, $action, $id, $values)) {
                        throw new OperationError('Data sudah berubah atau tidak tersedia.');
                    }
                } else {
                    [$function, $arguments] = $section['call'];
                    $parameters = array_map(static fn (string $key) => $values[$key], $arguments);
                    if ($action === 'edit') {
                        $this->repository->call($db, $section['edit'], [$id, ...$parameters]);
                    } else {
                        $this->repository->call($db, $function, $parameters);
                    }
                }
            }, false);
        } catch (PDOException $error) {
            throw OperationError::fromDatabase($error);
        }
    }

    private function validateDetails(array $fields, mixed $details): array
    {
        if ($fields === []) {
            return [[], []];
        }
        if (!is_array($details) || count($details) === 0 || count($details) > Validator::DETAIL_LIMIT) {
            return [[], ['general' => 'Isi 1 sampai ' . Validator::DETAIL_LIMIT . ' baris rincian.']];
        }
        $rows = [];
        $errors = [];
        foreach (array_values($details) as $index => $item) {
            if (!is_array($item)) {
                return [[], ['general' => 'Rincian tidak valid.']];
            }
            [$row, $issues] = Validator::fields($fields, $item);
            if ($issues !== []) {
                $errors[$index] = $issues;
            }
            $rows[] = $row;
        }
        return [$rows, $errors];
    }
}
