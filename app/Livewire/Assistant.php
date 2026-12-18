<?php

namespace App\Livewire;

use App\Models\Entry;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Assistant extends Component
{
    #[Locked]
    public bool $demo = false;

    #[Locked]
    public array $path = ['menu'];

    #[Locked]
    public array $messages = [['reply' => 'menu']];

    public string $input = '';

    public function choose(string $choice = ''): void
    {
        $this->resetValidation();
        $slug = last($this->path);
        $choice = strtolower(trim($choice !== '' ? $choice : $this->input));
        $this->input = '';
        $this->dispatch('chat-updated');

        if ($choice === 'menu') {
            $this->path = ['menu'];
            $this->messages = [['reply' => 'menu']];

            return;
        }
        if ($choice === 'kembali') {
            if (count($this->path) > 1) {
                array_pop($this->path);
            }
        } else {
            $choices = Entry::catalog()->get($slug)['choices'] ?? [];
            $index = $slug === 'menu' ? array_search($choice, range('a', 'e'), true) : (ctype_digit($choice) ? (int) $choice - 1 : false);
            if ($index === false || ! isset($choices[$index])) {
                $this->addError('input', $slug === 'menu'
                    ? 'Pilihan tidak dikenali. Ketik A / B / C / D / E untuk memilih layanan.'
                    : 'Pilihan tidak dikenali. Ketik nomor pilihan, kembali, atau menu.');

                return;
            }
            $this->path[] = $choices[$index];
        }
        $this->messages[] = ['choice' => strtoupper($choice), 'reply' => last($this->path)];
        $this->messages = array_slice($this->messages, -24);
    }

    public function render(): View
    {
        $catalog = Entry::catalog();
        $current = $catalog->get(last($this->path)) ?? $catalog->get('menu');

        return view('livewire.assistant', compact('current', 'catalog'));
    }
}
