<?php

namespace App\Livewire\Staff;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Antrean Validasi')]
class ValidationQueue extends Component
{
    use WithPagination;

    public string $status = 'submitted';

    public string $search = '';

    public function mount(): void
    {
        abort_unless(Auth::user()->isStaffOrAdmin(), 403);
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = Submission::query()
            ->with(['author', 'files', 'certificate'])
            ->search($this->search)
            ->latest('updated_at');

        if ($this->status !== '' && SubmissionStatus::tryFrom($this->status)) {
            $query->where('status', $this->status);
        }

        return view('livewire.staff.validation-queue', [
            'submissions' => $query->paginate(15),
        ]);
    }
}
