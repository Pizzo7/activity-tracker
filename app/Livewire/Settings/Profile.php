<?php

namespace App\Livewire\Settings;

use App\Concerns\ShowsSuccess;
use App\Models\LogEntry;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Staff keep their own phone number up to date here.
 * Their name, email, staff ID and job title are managed by an admin on the Staff page.
 * The name shows who did the work, so people cannot change it themselves.
 */
#[Title('Profile settings')]
class Profile extends Component
{
    use ShowsSuccess;

    public string $phone = '';

    /**
     * Fill the form with the current number.
     */
    public function mount(): void
    {
        $this->phone = Auth::user()->phone ?? '';
    }

    /**
     * Save the new number.
     */
    public function save(): void
    {
        $details = $this->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        Auth::user()->update($details);

        LogEntry::record('accounts', 'Changed their phone number');
        $this->showSuccess('Phone number saved', "Colleagues now see {$this->phone} next to your updates.");
    }
}
