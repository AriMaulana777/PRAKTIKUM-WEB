<?php

namespace App\Livewire\Complaints;

use App\Models\Complaint;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use App\Livewire\Concerns\Notifies;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Komplain')]
class Show extends Component
{
    use Notifies;

    #[Locked]
    public int $complaintId;

    public string $status = 'open';

    public string $resolution = '';

    public function mount(Complaint $complaint): void
    {
        Gate::authorize('view', $complaint);
        $this->complaintId = $complaint->id;
        $this->status = $complaint->status;
        $this->resolution = (string) $complaint->resolution;
    }

    private function complaint(): Complaint
    {
        $complaint = Complaint::findOrFail($this->complaintId);
        Gate::authorize('view', $complaint);

        return $complaint;
    }

    public function update(): void
    {
        $complaint = $this->complaint();
        Gate::authorize('update', $complaint);

        $this->validate([
            'status' => ['required', Rule::in(array_keys(Complaint::STATUSES))],
            'resolution' => ['nullable', 'string', 'max:2000', Rule::requiredIf(in_array($this->status, ['resolved', 'closed'], true))],
        ], [], ['resolution' => 'resolusi']);

        $old = $complaint->only(['status', 'resolution']);

        $complaint->update([
            'status' => $this->status,
            'resolution' => $this->resolution ?: null,
            'resolved_by' => in_array($this->status, ['resolved', 'closed'], true) ? auth()->id() : null,
        ]);

        AuditLogger::log('complaint.updated', $complaint, $old, $complaint->only(['status', 'resolution']));
        $this->notify('success', 'Komplain diperbarui.');
    }

    public function render()
    {
        return view('livewire.complaints.show', ['complaint' => $this->complaint()->load(['order.customer', 'item', 'creator'])]);
    }
}
