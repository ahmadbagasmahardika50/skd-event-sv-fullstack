<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileUploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function validEventPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Seminar Keamanan Siber SV',
            'organizer_name' => 'HMP D3 Teknik Informatika',
            'description' => 'Pengujian keamanan fitur unggah berkas.',
            'venue' => 'Aula Kampus Tirtomoyo UNS',
            'target_peserta' => 'SEMUA',
            'registration_open_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'registration_close_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'sessions' => [
                [
                    'name' => 'Sesi Utama',
                    'start_at' => now()->addDays(6)->format('Y-m-d H:i:s'),
                    'end_at' => now()->addDays(6)->addHours(3)->format('Y-m-d H:i:s'),
                    'quota_total' => 50,
                ],
            ],
        ], $overrides);
    }

    private function makePanitia(string $email = 'panitia@test.com'): User
    {
        return User::create([
            'name' => 'Panitia Uji',
            'email' => $email,
            'password' => 'password123',
            'role' => User::ROLE_PANITIA,
            'phone' => '081234567890',
            'is_active' => true,
        ]);
    }

    public function test_panitia_can_upload_valid_poster_and_private_document_with_uuid_rename(): void
    {
        $panitia = $this->makePanitia();

        $poster = UploadedFile::fake()->image('poster_acara.jpg', 800, 600)->size(500);
        $document = UploadedFile::fake()->create('proposal_rahasia.pdf', 400, 'application/pdf');

        $response = $this->actingAs($panitia, 'sanctum')
            ->postJson('/api/panitia/events', $this->validEventPayload([
                'poster' => $poster,
                'document' => $document,
            ]));

        $response->assertStatus(201);

        $event = Event::first();
        $this->assertStringNotContainsString('poster_acara', $event->poster_path);
        $this->assertStringNotContainsString('proposal_rahasia', $event->document_path);

        Storage::disk('public')->assertExists($event->poster_path);
        Storage::disk('local')->assertExists($event->document_path);
    }

    public function test_rejects_php_file_disguised_as_jpg_mime_spoofing(): void
    {
        $panitia = $this->makePanitia();
        $fakeImage = UploadedFile::fake()->createWithContent('shell.jpg', '<?php phpinfo(); ?>');

        $this->actingAs($panitia, 'sanctum')
            ->postJson('/api/panitia/events', $this->validEventPayload(['poster' => $fakeImage]))
            ->assertStatus(422);

        $this->assertEmpty(Storage::disk('public')->allFiles('posters'));
    }

    public function test_rejects_dangerous_double_extension_file(): void
    {
        $panitia = $this->makePanitia();
        $doubleExt = UploadedFile::fake()->image('shell.php.jpg', 400, 400)->size(200);

        $this->actingAs($panitia, 'sanctum')
            ->postJson('/api/panitia/events', $this->validEventPayload(['poster' => $doubleExt]))
            ->assertStatus(422);
    }

    public function test_rejects_polyglot_image_with_embedded_php_tag(): void
    {
        $panitia = $this->makePanitia();
        $realImage = UploadedFile::fake()->image('polyglot.jpg', 200, 200);
        $polyglotBytes = file_get_contents($realImage->getRealPath()) . "\n<?php system(\$_GET['cmd']); ?>";
        $polyglotFile = UploadedFile::fake()->createWithContent('polyglot.jpg', $polyglotBytes);

        $this->actingAs($panitia, 'sanctum')
            ->postJson('/api/panitia/events', $this->validEventPayload(['poster' => $polyglotFile]))
            ->assertStatus(422);
    }

    public function test_rejects_oversized_poster_exceeding_5mb(): void
    {
        $panitia = $this->makePanitia();
        $oversized = UploadedFile::fake()->image('raksasa.png', 1000, 1000)->size(6000);

        $this->actingAs($panitia, 'sanctum')
            ->postJson('/api/panitia/events', $this->validEventPayload(['poster' => $oversized]))
            ->assertStatus(422);
    }

    public function test_private_document_only_accessible_by_owner_or_superadmin(): void
    {
        $owner = $this->makePanitia('owner@test.com');
        $otherPanitia = $this->makePanitia('lain@test.com');
        $peserta = User::create([
            'name' => 'Peserta Uji',
            'email' => 'peserta@test.com',
            'password' => 'password123',
            'role' => User::ROLE_PESERTA,
            'phone' => '081299998888',
            'is_active' => true,
        ]);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/panitia/events', $this->validEventPayload([
                'poster' => UploadedFile::fake()->image('ok.jpg'),
                'document' => UploadedFile::fake()->create('izin.pdf', 300, 'application/pdf'),
            ]))
            ->assertStatus(201);

        $event = Event::first();

        // Peserta dan panitia lain wajib ditolak (403)
        $this->actingAs($peserta, 'sanctum')
            ->getJson("/api/events/{$event->id}/document")
            ->assertStatus(403);

        $this->actingAs($otherPanitia, 'sanctum')
            ->getJson("/api/events/{$event->id}/document")
            ->assertStatus(403);

        // Pemilik event diizinkan mengunduh (200)
        $this->actingAs($owner, 'sanctum')
            ->get("/api/events/{$event->id}/document")
            ->assertStatus(200);
    }
}