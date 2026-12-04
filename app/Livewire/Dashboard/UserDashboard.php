<?php

namespace App\Livewire\Dashboard;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Dasbor')]
class UserDashboard extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();

        $query = Submission::query()
            ->with(['author', 'certificate', 'files'])
            ->latest('updated_at');

        if (! $user->isStaffOrAdmin()) {
            $query->where('author_id', $user->id);
        }

        if ($this->statusFilter !== '' && SubmissionStatus::tryFrom($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        $stats = [
            'total' => (clone $query)->toBase()->getCountForPagination(),
            'submitted' => Submission::query()
                ->when(! $user->isStaffOrAdmin(), fn ($q) => $q->where('author_id', $user->id))
                ->where('status', SubmissionStatus::Submitted->value)
                ->count(),
            'revision' => Submission::query()
                ->when(! $user->isStaffOrAdmin(), fn ($q) => $q->where('author_id', $user->id))
                ->where('status', SubmissionStatus::RevisionRequired->value)
                ->count(),
            'published' => Submission::query()
                ->when(! $user->isStaffOrAdmin(), fn ($q) => $q->where('author_id', $user->id))
                ->where('status', SubmissionStatus::Published->value)
                ->count(),
        ];

        return view('livewire.dashboard.user-dashboard', [
            'user' => $user,
            'submissions' => $query->paginate(10),
            'stats' => $stats,
        ]);
    }
}
