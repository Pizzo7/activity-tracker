<?php

namespace App\Livewire\Settings;

use App\Concerns\ProfileValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Staff keep their own name and phone number up to date here.
 * Their email, staff ID and job title are managed by an admin on the Staff page.
 */
#[Title('Profile settings')]
class Profile extends Component
{
    use ProfileValidationRules;

    public string $name = '';

    public string $phone = '';

    /**
     * Fill the form with the current details.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->phone = Auth::user()->phone ?? '';
    }

    /**
     * Save the new details.
     */
    public function save(): void
    {
        $details = $this->validate([
            'name' => $this->nameRules(),
            'phone' => ['required', 'string', 'max:20'],
        ]);

        Auth::user()->update($details);

        Flux::toast(variant: 'success', text: 'Profile saved.');
    }
}
