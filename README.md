# Laravel Private File Downloads

This Laravel 13 example streams a generated PDF from an authenticated user's private storage directory. Missing files, invalid report IDs, and files in another user's directory produce a 404.

## Run the example tests

~~~sh
composer install
composer test
~~~

## Add this to an existing Laravel project

1. Use Laravel 13 on PHP 8.3+ with session authentication and positive integer user IDs. The example uses Laravel's bundled local filesystem adapter. Choose a storage mount accessible to both the report writer and the web server if they run on different hosts.
2. Add a named disk to the `disks` array in `config/filesystems.php`. Grant the application account read/write access to its directory and keep the directory outside the public web root.

   ~~~php
   'private-reports' => [
       'driver' => 'local',
       'root' => storage_path('app/private-reports'),
       'visibility' => 'private',
       'throw' => true,
   ],
   ~~~

3. Copy `PrivateReportFiles.php` to `app/Services/PrivateReportFiles.php` and change its namespace to `App\Services`. In `AppServiceProvider::register()`, import that class and `Illuminate\Support\Facades\Storage`, then bind the service to the private disk.

   ~~~php
   $this->app->bind(PrivateReportFiles::class, fn () => new PrivateReportFiles(
       Storage::disk('private-reports'),
   ));
   ~~~

4. In your authenticated report creation service, import `Illuminate\Support\Str`, generate an ID with `(string) Str::uuid()`, use `$ownerId` from the authenticated user, and save your generated PDF bytes. Store the UUID with the report record if your app needs to list or audit downloads.

   ~~~php
   Storage::disk('private-reports')->put(
       "reports/{$ownerId}/{$reportId}.pdf",
       $pdfBytes,
   );
   ~~~

5. Add an authenticated route in `routes/web.php`. Import `App\Services\PrivateReportFiles` and `Illuminate\Http\Request`. The same service call also works from an invokable controller.

   ~~~php
   Route::get('/reports/{reportId}/download', function (
       Request $request,
       PrivateReportFiles $files,
       string $reportId,
   ) {
       return $files->download((int) $request->user()->getAuthIdentifier(), $reportId);
   })->whereUuid('reportId')->middleware('auth')->name('reports.download');
   ~~~

6. Generate a PDF as a signed-in user, then open the link from `route('reports.download', ['reportId' => $reportId])`. Verify that the browser downloads the PDF as an attachment and the response includes `Cache-Control: private, no-store`. Sign in as a different user and verify that the same URL returns 404.
7. Copy `PrivateReportFilesTest.php` to `tests/Unit/PrivateReportFilesTest.php`, update the service import, and run `php artisan test --filter=PrivateReportFilesTest`. Add a route-level assertion with your real authentication guard to confirm that guests cannot reach the service.

[Laravel filesystem documentation](https://laravel.com/docs/13.x/filesystem)
