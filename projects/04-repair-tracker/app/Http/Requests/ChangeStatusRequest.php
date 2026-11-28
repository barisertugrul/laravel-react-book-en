<?php

namespace App\Http\Requests;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStatusRequest extends FormRequest
{
    /** Authorization can happen inside the Form Request too. */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('ticket'))
            || $this->user()->can('claim', $this->route('ticket'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Ticket $ticket */
        $ticket = $this->route('ticket');

        return [
            // Only statuses reachable from the current one are accepted
            'status' => ['required', Rule::enum(TicketStatus::class)->only($ticket->status->transitions())],
            // Transitions such as cancel and "ready → back to repair" need a reason
            'note' => [
                Rule::requiredIf(fn () => $ticket->status->requiresReason(
                    TicketStatus::tryFrom((string) $this->input('status')) ?? $ticket->status,
                )),
                'nullable', 'string', 'max:500',
            ],
            'is_public' => ['boolean'],
            'final_cost' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'status.enum' => 'This ticket can\'t move from its current status to the one you chose.',
            'note.required' => 'Please give a reason for this status change.',
        ];
    }
}
