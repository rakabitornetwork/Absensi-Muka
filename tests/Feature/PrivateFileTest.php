<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateFileTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_signed_in_admins_can_open_private_files(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('attachments/surat.pdf', 'rahasia');
        $url = route('admin.files.show', 'attachments/surat.pdf');

        $this->get($url)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get($url)->assertOk()->assertStreamedContent('rahasia');
    }

    public function test_paths_outside_the_private_folders_are_not_served(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lain/data.txt', 'x');
        $this->actingAs(User::factory()->create());

        $this->get('/admin/files/lain/data.txt')->assertNotFound();
        $this->get('/admin/files/attachments/../lain/data.txt')->assertNotFound();
    }
}
