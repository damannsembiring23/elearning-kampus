<?php

namespace App\Livewire\Manage;

use App\Livewire\Core\ResourceManager;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Akun mahasiswa & dosen e-learning. Akun baru: kata sandi awal = NIM/NIDN. */
class PeopleManager extends ResourceManager
{
    protected function model(): string
    {
        return User::class;
    }

    protected function heading(): string
    {
        return 'Pengguna kelas';
    }

    protected function subheading(): ?string
    {
        return 'Mahasiswa dan dosen. Akun baru memakai NIM/NIDN sebagai kata sandi awal.';
    }

    protected function permission(): string
    {
        return 'classes.manage';
    }

    protected function scopeQuery(Builder $query): Builder
    {
        return $query->role(['mahasiswa', 'dosen'])->with('roles');
    }

    protected function searchable(): array
    {
        return ['name', 'email', 'identity_number'];
    }

    protected function columns(): array
    {
        return ['identity_number' => ['label' => 'NIM / NIDN'], 'name' => ['label' => 'Nama'], 'email' => ['label' => 'Email'], 'role' => ['label' => 'Peran', 'sortable' => false]];
    }

    public function cell(Model $row, string $key, array $column): string
    {
        return $key === 'role' ? ucfirst((string) $row->getRoleNames()->first()) : parent::cell($row, $key, $column);
    }

    public function edit(string|int $id): void
    {
        parent::edit($id);
        $this->form['role'] = User::find($id)->getRoleNames()->first();
    }

    protected function fields(): array
    {
        return [
            'identity_number' => ['label' => 'NIM / NIDN', 'rules' => ['required', 'alpha_num', 'max:20', Rule::unique('users', 'identity_number')->ignore($this->editingId)]],
            'name' => ['label' => 'Nama', 'rules' => ['required', 'string', 'max:150']],
            'email' => ['label' => 'Email', 'type' => 'email', 'rules' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->editingId)]],
            'role' => ['label' => 'Peran', 'type' => 'select', 'options' => ['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen'], 'default' => 'mahasiswa', 'rules' => ['required', 'in:mahasiswa,dosen']],
        ];
    }

    protected function beforeSave(array $data): array
    {
        unset($data['role']);
        if ($this->editingId === null) {
            $data['password'] = $data['identity_number'];
            $data['is_active'] = true;
        }

        return $data;
    }

    protected function afterSave(Model $model, array $data, bool $created): void
    {
        $model->syncRoles([$this->form['role']]);
    }
}
