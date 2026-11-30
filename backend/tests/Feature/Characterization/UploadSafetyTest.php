<?php

namespace Tests\Feature\Characterization;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/**
 * Finding #45: uploads accepted any content (profile photo had no type check; company media
 * checked only the uploader-chosen extension). Real files are used here because fake test
 * files report a type based on their name, not their content.
 */
class UploadSafetyTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /** A real temporary file whose content is a PHP script, uploaded under an innocent name. */
    private function phpAs(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, "<?php echo shell_exec(\$_GET['c']); ?>");

        return new UploadedFile($path, $name, null, null, true);
    }

    private function assertNoScriptsStored(): void
    {
        $this->assertSame([], Storage::disk('public')->allFiles(), 'Nothing should be stored from a rejected upload.');
    }

    public function test_profile_photo_rejects_a_php_file_named_as_an_image(): void
    {
        $user = $this->makeUser();

        $res = $this->actingAs($user)->put('/api/profile/info', ['profile_image' => $this->phpAs('me.png')], ['Accept' => 'application/json']);

        $res->assertUnprocessable();
        $this->assertNoScriptsStored();
    }

    public function test_company_media_rejects_a_php_file_named_as_an_image(): void
    {
        $company = $this->makeCompany();

        $this->actingAs($company)->post('/api/company/media', ['type' => 'photo', 'files' => [$this->phpAs('logo.png')]], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertNoScriptsStored();
    }

    public function test_any_endpoint_rejects_executable_uploads(): void
    {
        $user = $this->makeUser();
        $card = $this->makeCard($user);

        $this->actingAs($user)->post("/api/cards/{$card->id}/upload-image", ['image' => UploadedFile::fake()->create('x.phtml', 1, 'image/png')], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertNoScriptsStored();
    }

    public function test_real_images_still_upload(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put('/api/profile/info', ['profile_image' => UploadedFile::fake()->image('me.jpg')], ['Accept' => 'application/json'])->assertOk();
        $this->assertNotNull($user->fresh()->profile_image);
    }

    /** A plain string in profile_image (e.g. the current URL echoed back) is ignored, not saved as the image path. */
    public function test_profile_image_string_is_ignored(): void
    {
        $user = $this->makeUser(['profile_image' => 'avatars/original.jpg']);

        $this->actingAs($user)->putJson('/api/profile/info', ['profile_image' => 'https://evil.example/pixel.gif', 'bio' => 'Hi'])->assertOk();
        $this->assertSame('avatars/original.jpg', $user->fresh()->profile_image);
    }
}
