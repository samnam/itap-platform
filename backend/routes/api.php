<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

// Controllers Imports
use App\Http\Controllers\Controller;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AdminCardController;
use App\Http\Controllers\LinkTypesController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\SuperAdminNotificationController;
use App\Http\Controllers\SuperAdminEmployeeController;
use App\Http\Controllers\SuperAdminCompanyController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\NfcInventoryController;
use App\Http\Controllers\ProfileLinksController;
use App\Http\Controllers\AiAutomationController;
use App\Http\Controllers\UserStatisticsController;
use App\Http\Controllers\UserMetadataController;

// Company
use App\Http\Controllers\Company\CompanyController;
use App\Http\Controllers\Company\CompanyCardController;
use App\Http\Controllers\Company\CompanyMediaController;
use App\Http\Controllers\Company\BusinessHourController;
use App\Http\Controllers\Company\PublicCompanyController;
use App\Http\Controllers\Company\CompanyServiceController;
use App\Http\Controllers\Company\CompanyLocationController;
use App\Http\Controllers\Company\CompanySettingsController;
use App\Http\Controllers\Company\CompanyAnalyticsController;
use App\Http\Controllers\Company\CompanyStatisticsController;
use App\Http\Controllers\Company\CompanyCertificationController;
use App\Http\Controllers\Company\LeadNotificationController;
use App\Http\Controllers\Company\NFCCompanyController;
use App\Http\Controllers\QrConfigController;

// Auth Controllers Imports
use App\Http\Controllers\Auth\VerifyOtpController;
use App\Http\Controllers\Auth\ResendOtpController;
use App\Http\Controllers\Auth\AppleAuthController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\CompanyRegisterController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\ReviewAuthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ==========================
// 1. PUBLIC ROUTES (No Auth)
// ==========================
Route::match(['get', 'post'], '/qr/{url}', fn () => response(''))
    ->where('url', '.*')
    ->middleware(['throttle:30,1', 'qr.proxy']);
// --- Registration ---
Route::post('/in.register', [RegisteredUserController::class, 'storeIn'])->name('registerIn');
// Route::post('/co.register', [CompanyRegisterController::class, 'register'])->name('registerCo');

// --- Authentication ---
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login');
Route::post('/verify-otp', VerifyOtpController::class)->middleware('throttle:10,1');
Route::post('/resend-otp', ResendOtpController::class)->middleware('throttle:5,1');

// --- Password Reset ---
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware(['guest', 'throttle:10,1'])->name('password.store');

// --- Social Login
Route::post('/auth/google/auto', [SocialAuthController::class, 'auto']);
Route::post('/auth/apple/auto',  [AppleAuthController::class,  'auto']);

Route::post('cards/{cardId}/analytics/track', [AnalyticsController::class, 'trackInteraction']);
// Save Contact "Lead"
Route::post('/cards/{cardId}/leads', [LeadController::class, 'store']);
// --- Public Card & Profile Access ---
// Note: These allows public viewing of cards/profiles (e.g. when NFC is tapped)


// ==========================
// 2. PROTECTED ROUTES (Need Token)
// ==========================
Route::middleware(['auth:sanctum'])->group(function () {
    
    // Ensure email/phone is verified
    Route::middleware(['verified'])->group(function () {

        // --- Core User Info ---
        Route::get('/user', [ProfileController::class, 'index']);
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
        // --- Email Verification ---
        Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->middleware(['throttle:6,1'])
            ->name('verification.send');
        
        // --- User Utilities ---
        Route::get('/link-types', [LinkTypesController::class, 'index']); // For dropdowns

        // ----------------------------------------------------
        // COMPANY MANAGEMENT (For Company Owner/Admin)
        // ----------------------------------------------------
        
        
        Route::prefix('/company')->middleware('company')->group(function() {

            // Company Profile & Stats
            Route::controller(CompanyController::class)->group(function () {
                Route::put('/profile/info', 'update');
                Route::post('/upload-logo', 'uploadLogo');
                Route::get('/statistics', 'statistics');
            });

            // Departments
            Route::controller(DepartmentController::class)->prefix('/departments')->group(function() {
                // Static Actions (Import/Export FIRST)
                Route::post('/import', 'import');
                Route::get('/export', 'export');
    
                // General Actions
                Route::get('/', 'index'); 
                Route::post('/', 'store'); 
    
                // Dynamic Actions ({id} LAST)
                Route::put('/{id}', 'update'); 
                Route::delete('/{id}', 'destroy'); 
            });

            // Business Hours
            Route::controller(BusinessHourController::class)->prefix('/business-hours')->group(function() {
                Route::get('/', 'index');
                Route::post('/', 'update');
            });

            // Services Showcase
            Route::controller(CompanyServiceController::class)->prefix('/services')->group(function () {
                Route::get('/', 'index');
                Route::post('/', 'store');
                Route::post('/reorder', 'reorder'); // Reorder services
                Route::post('/{id}', 'update');     // Using POST for image uploads in updates
                Route::delete('/{id}', 'destroy');
            });

            Route::controller(CompanyLocationController::class)->prefix('/locations')->group(function () {
                Route::get('/', 'index');
                Route::post('/', 'store');
                Route::put('/{id}', 'update');
                Route::delete('/{id}', 'destroy');
            });

            // Employees
            Route::controller(EmployeeController::class)->prefix('/employees')->group(function () {
                // Static Actions (Import/Export FIRST)
                Route::post('/import', 'import');
                Route::get('/export', 'export');
                Route::get('/slug/check', 'checkSlugAvailability');
    
                // General Actions
                Route::get('/', 'index');  
                Route::post('/', 'store'); 
    
                // Dynamic Actions ({id} LAST)
                Route::get('/department/{id}', 'getByDepartment');
                Route::delete('/{id}', 'destroy');
                Route::post('/{id}/media', 'updateMedia');
                Route::put('/{id}/status', 'updateStatus');
                Route::match(['get', 'put'], '/{id}/info', 'updateInfo');
                Route::put('/{id}/subscription', 'updateSubscription');
                Route::put('/{id}/department', 'updateDepartment');
            });

            Route::get('/employees/cards', [CardController::class, 'getCompanyCards']);
            
            // Company Cards Management (For Managers)
            Route::controller(CompanyCardController::class)->prefix('/cards')->group(function () {
                        Route::get('/', 'index');      // List Inventory
                        Route::post('/issue', 'issue');     // Issue New Card
                        Route::post('/reassign', 'reassign'); // Reassign Card
                        Route::post('/swap', 'swap');         // Swap Physical Tag

            });

            // Certifications
            Route::controller(CompanyCertificationController::class)->prefix('certifications')->group(function () {
                Route::get('/', 'index');
                Route::post('/', 'store');
                Route::delete('/{id}', 'destroy');
            });

            // Company Settings, SEO & Integrations
            Route::controller(CompanySettingsController::class)->prefix('settings')->group(function () {
                Route::get('/', 'show');    // Fetch current settings
                Route::post('/', 'update'); // Update settings

                Route::get('/branding', 'showBranding'); // Update Branding
                Route::post('/branding', 'updateBranding'); // Update Branding

                Route::get('/qr-config', [QrConfigController::class, 'show']);
                Route::put('/qr-config', [QrConfigController::class, 'update']);
            });

            // Media & Files
            Route::controller(CompanyMediaController::class)->prefix('media')->group(function () {
                Route::get('/', 'index');          // Get all media
                Route::post('/', 'store');         // Upload files (Multiple)
                Route::delete('/{id}', 'destroy'); // Delete file
            });

            Route::post('/cards', [CompanyCardController::class, 'store']);

            // Analytics Routes
            Route::controller(CompanyStatisticsController::class)->prefix('stats')->group(function(){
                Route::get('/', 'getCompanyStats');
                Route::get('/{card_number}', 'getCardStats');
            });

            Route::controller(CompanyAnalyticsController::class)->prefix('analytics')->group(function () {
                
                // General Overview (Total Cards, Taps, Leads)
                Route::get('/overview', 'getOverview');
                
                // Activity Chart Data (Accepts query param: ?range=7_days, 30_days, year)
                Route::get('/activity', 'getActivityChart');
                
                // Device, Browser & Location Stats (Pie/Donut Charts)
                Route::get('/devices', 'getDeviceStats');

                // Leads Heatmap (lat/lng points with employee filter support)
                Route::get('/leads-heatmap', 'getLeadsHeatmap');

                // Top 3 Scoring Employees (tap=1, lead=10)
                Route::get('/top-employees', 'getTopEmployees');

            });

            Route::controller(LeadController::class)->prefix('leads')->group(function(){
                Route::get('/all', 'getCompanyAllLeads');
                Route::post('/transfer', 'transferLeads');
            });

            Route::controller(LeadNotificationController::class)->prefix('leads')->group(function () {
                Route::get('/notification-settings', 'show');
                Route::put('/notification-settings', 'update');
                Route::post('/notification-settings/resubscribe', 'resubscribe');
            });

            // NFC Tags Management
            Route::controller(NFCCompanyController::class)->prefix('nfc-tags')->group(function () {
                Route::get('/', 'index');
                Route::get('/{id}', 'show');
                Route::post('/assign', 'assign');
                Route::post('/{id}/unassign', 'unassign');
                Route::post('/{id}/blacklist', 'blacklist');
            });

        });

        // ----------------------------------------------------
        // INDIVIDUAL USER / EMPLOYEE ACTIONS                 |
        // ----------------------------------------------------
        
        // 1. My Links
        Route::controller(ProfileLinksController::class)->prefix('profile/links')->group(function () {
            Route::get('/', 'index');   
            Route::post('/', 'store');  
            Route::put('/reorder', 'reorder');
            Route::put('/{id}', 'update'); 
            Route::delete('/{id}', 'destroy'); 
        });

        // 2. My Profile Info
        Route::controller(ProfileController::class)->prefix('profile')->group(function (){
            Route::post('/upload-image', 'uploadImage');
            Route::put('/info', 'update');
            Route::post('/fcm-token', 'updateFcmToken');
            Route::post('/location', 'updateLocation');
            Route::get('/notifications', 'getNotifications');
            Route::post('/notifications/{id}/read', 'markNotificationAsRead');
            Route::post('/notifications/read-all', 'markAllNotificationsAsRead');
            Route::delete('/delete', 'destroy');
        });

        // User metadata (device, app version, age, etc.)
        Route::controller(UserMetadataController::class)->prefix('metadata')->middleware('individual')->group(function () {
            Route::post('/', 'store');
        });

        // 3. My Cards (Actions on my own cards)
        
        Route::prefix('cards')->group(function(){

            // 1. Static Routes
            Route::get('/me', [CardController::class, 'myCards']);
            Route::get('/primary', [CardController::class, 'showPrimary']);
            Route::get('/{card}/wallet-pass', [CardController::class, 'downloadWalletPass']);
            Route::post('/virtual', [CardController::class, 'storeVirtual']);
            Route::get('/leads/all', [LeadController::class, 'getAllLeads']);

            // 2. Claim Route
            Route::post('/claim', [CardController::class, 'claim']);

            // 3. Leads Routes
            Route::get('/{id}/leads/export', [LeadController::class, 'export']); 
            Route::get('/{cardId}/leads', [LeadController::class, 'getCardLeads']);
            Route::post('/{cardId}/leads/manual', [LeadController::class, 'storeManual']);
            
            Route::put('/{cardId}/leads/{leadId}', [LeadController::class, 'update']);
            
            // Note: Duplicate delete routes kept as requested
            Route::delete('/{cardId}/leads/{leadId}', [LeadController::class, 'destroy']);
            // 4. Analytics & Stats
            Route::get('/{card}/locations', [AnalyticsController::class, 'getCardLocations']); // Country Analytic

            Route::post('/{card}/stats', [AnalyticsController::class, 'getCardStats']); // Analytics
            Route::get('/{num}/statistics', [UserStatisticsController::class, 'getCardStats']);
            // 5. Card Settings & Actions
            Route::put('/{id}/profile', [CardController::class, 'updateProfile']);
            Route::post('/{id}/upload-image', [CardController::class, 'uploadCardImage']);
            Route::patch('/{id}/primary', [CardController::class, 'setPrimary']);
            Route::post('/{id}/freeze', [CardController::class, 'freeze']);

            // 6. Generic CRUD (Must be last)
            Route::delete('/{id}', [CardController::class, 'destroy']);
            Route::get('/{id}', [CardController::class, 'show']);

        });

        // 4. My Orders
        Route::controller(OrderController::class)->prefix('order')->middleware('individual')->group(function (){
            Route::get('/', 'index');   
            Route::post('/', 'store');  
            Route::put('/{id}', 'update'); 
            Route::delete('/{id}', 'destroy');
        });

        // 5. Statistics
        // Get stats for a specific card (Taps, Leads, Location breakdown)
        Route::get('/statistics', [UserStatisticsController::class, 'getUserStats']);

        Route::controller(AiAutomationController::class)->prefix('ai')->middleware('individual')->group(function (){
            // Image reading calls a paid model: 20 per hour per user.
            Route::post('/extract_card_info_from_image', 'extract_card_info_from_image')->middleware('throttle:20,60');
            Route::post('/extract_contact_from_image', 'extract_contact_from_image')->middleware('throttle:20,60');
            Route::post('/animate_card_image', 'animate_card_image');  
            Route::post('/upload_card_video', 'upload_card_video');  
            Route::post('/remove_animation', 'remove_animation');
        });

        // ----------------------------------------------------
        // REVIEW ACCOUNT ROUTES
        // ----------------------------------------------------
        Route::controller(ReviewAuthController::class)->prefix('review')->middleware('individual')->group(function () {
            Route::get('/claimed-url', 'getClaimedUrl');
            Route::put('/claimed-url', 'setClaimedUrl')->middleware('throttle:review-claimed-url');
        });
    });
});

// ==========================
// 3. SUPER ADMIN ROUTES
// ==========================
Route::middleware(['auth:sanctum', 'super_admin', 'verified'])->prefix('admin')->group(function () {

    Route::controller(SuperAdminEmployeeController::class)->prefix('employees')->group(function () {
        Route::post('/bulk', 'bulkStore');
    });

    Route::controller(SuperAdminCompanyController::class)->prefix('companies')->group(function () {
        Route::post('/', 'store');
    });

    Route::post('/co.register', [CompanyRegisterController::class, 'register'])->name('registerCo');

    // 1. Link Types
    Route::controller(LinkTypesController::class)->prefix('link-types')->group(function () {
        Route::get('/', 'index'); 
        Route::post('/', 'store'); 
        Route::put('/{id}', 'update'); 
        Route::delete('/{id}', 'destroy'); 
    });
    
    Route::controller(ProductController::class)->prefix('products')->group(function () {

        // Create New Product
        Route::post('/', 'store'); 
        // Update Product Basic Info (Name, Desc)
        Route::post('/{id}', 'update'); 
        // Delete Product (Safe Delete)
        Route::delete('/{id}', 'destroy'); 

        // --- Variant Management Routes ---
        // Add new variant OR Add stock to existing one
        Route::post('/variant/add', 'addVariant'); // Changed URL slightly for clarity

        // Update Variant (Price, Qty with NFC logic, Images)
        // Note: Use POST for file uploads
        Route::post('/variants/{id}/update', 'updateVariant');

        // Delete Variant (Safe Delete)
        Route::delete('/variants/{id}', 'deleteVariant');

        // Get Inventory UUIDs for a specific Variant
        Route::get('/variants/{id}/inventory', 'getVariantInventory');
    });

    // 2. NFC Inventory
    Route::prefix('nfc-tags')->group(function () {
        Route::controller(NfcInventoryController::class)->group(function(){
            Route::get('/generate-unique', 'getNfcTag');
            Route::post('/add-burned', 'addBurnedNfcTag');
            Route::put('/variants/{variant_id}/stock', 'updateVariantStock');
            Route::put('/{tag_id}', 'update');
            Route::get('/companies', 'showCompanies');
            Route::get('/batches', 'getBatches');
            Route::post('/counts', 'indexCounts');
            Route::get('/{id}', 'show');
            Route::get('/', 'index');
        });

        Route::post('/{id}/action',[AdminCardController::class, 'action']); 

    });

    Route::controller(NfcInventoryController::class)->prefix('inventory')->group(function () {
        Route::put('/{tag_id}', 'update'); 
        Route::delete('/{tag_id}', 'destroy');
    });

    // 3. Global Cards Control
    Route::controller(AdminCardController::class)->prefix('cards')->group(function () {
        Route::get('/', 'index'); 
    });

    // // 4. Orders Control
    // Route::controller(OrderController::class)->prefix('order')->middleware('individual')->group(function () {
    //     Route::get('/all', 'superAdminIndex');
    //     Route::put('/status/{id}', 'status');    
    // });


    Route::controller(SuperAdminController::class)->group(function () {
        // Dashboard
        Route::get('/statistics', 'getAllStatistics');

        // Resources
        Route::get('/users', 'getUsers');
        Route::get('/users/{id}/full', 'getUserFullDetails');
        Route::put('/users/{id}', 'updateUser');
        Route::put('/users/{id}/cards/{cardId}', 'updateUserCard');
        Route::post('/users/{id}/profile-image', 'updateUserProfileImage');
        Route::post('/users/{userId}/cards/{cardId}/images', 'updateUserCardImages');
        Route::post('/companies/{id}/logo', 'updateCompanyLogo');
        Route::post('/companies/{companyId}/cards/{cardId}/images', 'updateCompanyCardImages');
        Route::get('/search', 'getUnifiedSearch');
        Route::get('/search/counts', 'getSearchCounts');
        Route::get('/orders', 'getOrders');
        Route::get('/orders-stats', 'getOrdersStats');
        
        // Update Order Status
        Route::put('/orders/{id}/status', 'updateOrderStatus');

        // Bulk Delete
        Route::post('/users/bulk-delete', 'bulkDeleteUsers');
        Route::post('/companies/bulk-delete', 'bulkDeleteCompanies');

        Route::post('/leads/random', 'createRandomLeads');
        Route::post('/analytics/fake', 'createFakeAnalytics');
        Route::post('/nfc-tags/fake-claimed', 'createFakeClaimedNfcTags');

    });

    Route::controller(SuperAdminNotificationController::class)->prefix('notifications')->group(function () {
        Route::get('/history', 'getHistory');
        Route::post('/send', 'send');
    });

});

// ==========================
// 4. PUBLIC CATCH-ALL 
// ========================== 

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{idOrSlug}', [ProductController::class, 'show']);
// Public checkout: rate limited because orders reserve stock before any payment.
Route::post('/order', [OrderController::class ,'store'])->middleware('throttle:5,1');


Route::get('/company/{slug}', [PublicCompanyController::class, 'getBySlug']);

Route::domain('in.itap.qa')->group(function () {
 
    Route::get('/{card_number}/{user_slug?}', [CardController::class, 'showMetadataByCard'])
        ->where('card_number', '[0-9]+'); 

    Route::get('/{tag_id}', [CardController::class, 'getPrimaryByTag']);

});

Route::get('/tag/{tag_id}', [CardController::class, 'getPrimaryByTag']);
Route::get('/{card_number}/{user_slug}', [CardController::class, 'showByCardNumber']);
Route::get('/{slug}', [ProfileController::class, 'showBySlug']);
