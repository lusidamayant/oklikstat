<?php

namespace App\Livewire;

use App\Models\Entry;
use App\Support\PortalDirectory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DirectorySearch extends Component
{
    use WithPagination;

    #[Url]
    public string $q = '';

    #[Url]
    public string $jenis = '';

    public function search(): void
    {
        $this->q = trim($this->q);
        $this->resetPage();
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('q', 'jenis');
        $this->resetPage();
    }

    public function updatedJenis(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $types = Entry::TYPES;
        $home = route('home');
        $catalog = Entry::catalog();
        $results = PortalDirectory::search($catalog, $this->q, $this->jenis, (int) $this->getPage(), $home);
        $bps = $catalog->get('bps');

        return view('livewire.directory-search', compact('home', 'types', 'results', 'bps'));
    }
}
