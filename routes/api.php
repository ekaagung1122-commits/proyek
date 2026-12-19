<?php

use App\Http\Controllers\Admin\TrackingController as AdminTrackingController;
use App\Http\Controllers\AdminBasecamp\BasecampController as AdminBasecampBasecampController;
use App\Http\Controllers\AdminBasecamp\BookingController as AdminBasecampBookingController;
use App\Http\Controllers\AdminBasecamp\DashboardController as AdminBasecampDashboardController;
use App\Http\Controllers\AdminBasecamp\JalurController;
use App\Http\Controllers\AdminBasecamp\KuotaController;
use App\Http\Controllers\AdminBasecamp\PeralatanController as AdminBasecampPeralatanController;
use App\Http\Controllers\AdminBasecamp\ReportController as AdminBasecampReportController;
use App\Http\Controllers\AdminGunung\AdminRequestController as AdminGunungAdminRequestController;
use App\Http\Controllers\AdminGunung\BasecampController;
use App\Http\Controllers\AdminGunung\DashboardController as AdminGunungDashboardController;
use App\Http\Controllers\AdminGunung\GunungController as AdminGunungGunungController;
use App\Http\Controllers\AdminGunung\ReportController;
use App\Http\Controllers\Api\PeralatanController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\SuperAdmin\ActivityLogController;
use App\Http\Controllers\SuperAdmin\AdminRequestController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\GunungController as SuperAdminGunungController;
use App\Http\Controllers\SuperAdmin\NotificationController as SuperAdminNotificationController;
use App\Http\Controllers\SuperAdmin\PromoController;
use App\Http\Controllers\SuperAdmin\UserController;
use App\Http\Controllers\User\AdminRequestController as UserAdminRequestController;
use App\Http\Controllers\User\BasecampController as UserBasecampController;
use App\Http\Controllers\User\BookingController;
use App\Http\Controllers\User\ChatbotController;
use App\Http\Controllers\User\GunungController as UserGunungController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\PromoController as UserPromoController;
use App\Http\Controllers\User\RecommendationController;
use App\Http\Controllers\User\ReviewController;
use App\Http\Controllers\User\TrackingController as UserTrackingController;
use Illuminate\Support\Facades\Route;

// Authentication routes
// Mobile: dilindungi Firebase App Check + rate limit (tanpa CAPTCHA).
Route::post('/login', [AuthController::class, 'login'])->middleware(['throttle:5,1', 'firebase.app_check']);
Route::post('/register', [AuthController::class, 'register'])->middleware(['throttle:3,10', 'firebase.app_check']);
Route::post('/google-login', [AuthController::class, 'googleLogin'])->middleware(['throttle:10,1', 'firebase.app_check']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// Web: wajib Turnstile (CAPTCHA) + Firebase App Check.
Route::prefix('web')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware(['throttle:5,1', 'turnstile', 'firebase.app_check']);
    Route::post('/register', [AuthController::class, 'register'])->middleware(['throttle:3,10', 'turnstile', 'firebase.app_check']);
});

// belum ditest postman
Route::post('/password/forgot', [ForgotPasswordController::class, 'forgotPassword'])->middleware(['throttle:3,10', 'firebase.app_check']);
Route::post('/password/reset', [ForgotPasswordController::class, 'resetPassword'])->middleware(['throttle:5,10', 'firebase.app_check']);

// Protected route for admin role
Route::middleware(['auth:sanctum', 'role:admin_gunung,super_admin,admin_basecamp'])->get('/admin', function () {
    return response()->json([
        'message' => 'Admin Masuk',
    ]);
});

// Admin Basecamp Routes
// belum ditest postman
Route::prefix('admin-basecamp')
    ->middleware(['auth:sanctum', 'role:admin_basecamp'])
    ->group(function () {
        Route::get('/bookings', [AdminBasecampBookingController::class, 'index']);
        Route::get('/bookings/{id}', [AdminBasecampBookingController::class, 'show']);
        Route::patch('/bookings/{id}/checkin', [AdminBasecampBookingController::class, 'checkin']);
        Route::patch('/bookings/{id}/checkout', [AdminBasecampBookingController::class, 'checkout']);
        Route::patch('/bookings/{id}/cancel', [AdminBasecampBookingController::class, 'cancel']);

        Route::get('/basecamp', [AdminBasecampBasecampController::class, 'show']);
        Route::put('/basecamp/harga-tiket', [AdminBasecampBasecampController::class, 'updateHargaTiket']);

        Route::get('/basecamps/{basecampId}/kuotas', [KuotaController::class, 'index']);
        Route::get('/basecamps/{basecampId}/kuotas/{id}', [KuotaController::class, 'show']);
        Route::post('/basecamps/{basecampId}/kuotas', [KuotaController::class, 'store']);
        Route::put('/basecamps/{basecampId}/kuotas/{id}', [KuotaController::class, 'update']);
        Route::delete('/basecamps/{basecampId}/kuotas/{id}', [KuotaController::class, 'destroy']);

        Route::get('/basecamps/{basecampId}/jalurs', [JalurController::class, 'index']);
        Route::get('/basecamps/{basecampId}/jalurs/{id}', [JalurController::class, 'show']);
        Route::post('/basecamps/{basecampId}/jalurs', [JalurController::class, 'store']);
        Route::put('/basecamps/{basecampId}/jalurs/{id}', [JalurController::class, 'update']);
        Route::delete('/basecamps/{basecampId}/jalurs/{id}', [JalurController::class, 'destroy']);

        Route::get('/kategori-peralatan', [AdminBasecampPeralatanController::class, 'kategoriList']);
        Route::get('/basecamps/{basecampId}/peralatans', [AdminBasecampPeralatanController::class, 'index']);
        Route::get('/basecamps/{basecampId}/peralatans/{id}', [AdminBasecampPeralatanController::class, 'show']);
        Route::post('/basecamps/{basecampId}/peralatans', [AdminBasecampPeralatanController::class, 'store']);
        Route::put('/basecamps/{basecampId}/peralatans/{id}', [AdminBasecampPeralatanController::class, 'update']);
        Route::delete('/basecamps/{basecampId}/peralatans/{id}', [AdminBasecampPeralatanController::class, 'destroy']);

        Route::get('/dashboard', [AdminBasecampDashboardController::class, 'index']);
        Route::get('/dashboard/charts', [AdminBasecampDashboardController::class, 'chart']);

        Route::get('/reports', [AdminBasecampReportController::class, 'index']);
        Route::get('/reports/pdf', [AdminBasecampReportController::class, 'downloadPdf']);

        Route::patch(
            '/bookings/{id}/confirm',
            [AdminBasecampBookingController::class, 'confirm']
        );
    });

// Admin Gunung Routes
Route::prefix('admin-gunung')
    ->middleware(['auth:sanctum', 'role:admin_gunung'])
    ->group(function () {
        Route::post('/requests', [AdminGunungAdminRequestController::class, 'requestAdminBasecamp']);
        Route::get('/requests', [AdminGunungAdminRequestController::class, 'index']);

        Route::get('/gunungs', [AdminGunungGunungController::class, 'index']);
        Route::get('/gunungs/{id}', [AdminGunungGunungController::class, 'show']);
        Route::post('/gunungs', [AdminGunungGunungController::class, 'store']);
        Route::put('/gunungs/{id}', [AdminGunungGunungController::class, 'update']);
        Route::delete('/gunungs/{id}', [AdminGunungGunungController::class, 'destroy']);
        Route::post('/gunungs/{id}/galeri', [AdminGunungGunungController::class, 'tambahGaleri']);

        // belum ditest postman
        Route::get('/basecamps', [BasecampController::class, 'index']);
        Route::get('/basecamps/{id}', [BasecampController::class, 'show']);
        Route::post('/basecamps', [BasecampController::class, 'store']);
        Route::put('/basecamps/{id}', [BasecampController::class, 'update']);
        Route::delete('/basecamps/{id}', [BasecampController::class, 'destroy']);
        Route::patch('/basecamps/{id}/assign-admin', [BasecampController::class, 'assignAdminBasecamp']);

        // belum ditest postman
        Route::get('/reports', [ReportController::class, 'index']);
        Route::get('/reports/pdf', [ReportController::class, 'downloadPdf']);

        // belum ditest postman
        Route::get('/dashboard', [AdminGunungDashboardController::class, 'index']);
        Route::get('/dashboard/charts', [AdminGunungDashboardController::class, 'chart']);
    });

// Super Admin Routes
Route::prefix('super-admin')
    ->middleware(['auth:sanctum', 'role:super_admin'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/dashboard/charts', [DashboardController::class, 'chart']); // blm di test

        Route::get('/requests', [AdminRequestController::class, 'index']);
        Route::post('/requests/{id}/approve', [AdminRequestController::class, 'approve']);
        Route::post('/requests/{id}/reject', [AdminRequestController::class, 'reject']);

        Route::get('/users', [UserController::class, 'index']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);
        Route::delete('/users/{id}/roles/{role}', [UserController::class, 'removeRole']);

        Route::get('/promos', [PromoController::class, 'index']);
        Route::post('/promos', [PromoController::class, 'store']);
        Route::get('/promos/{promo}', [PromoController::class, 'show']);
        Route::put('/promos/{promo}', [PromoController::class, 'update']);
        Route::delete('/promos/{promo}', [PromoController::class, 'destroy']);

        Route::get('/gunungs', [SuperAdminGunungController::class, 'index']);

        // belum ditest postman
        Route::get('/activity-logs', [ActivityLogController::class, 'index']);

        // Broadcast notifikasi ke user
        Route::post('/notifications/broadcast', [SuperAdminNotificationController::class, 'broadcast']);
    });

// Tracking GPS - dipakai bersama oleh super admin, admin gunung, admin basecamp.
// Pembatasan data per role dilakukan di dalam controller.
Route::prefix('admin/tracking')
    ->middleware(['auth:sanctum', 'role:super_admin,admin_gunung,admin_basecamp'])
    ->group(function () {
        Route::get('/hikers', [AdminTrackingController::class, 'hikers']);
        Route::get('/history', [AdminTrackingController::class, 'history']);
        Route::get('/bookings/{id}', [AdminTrackingController::class, 'showBooking']);
    });

// User Routes
Route::prefix('user')
    ->group(function () {
        Route::get('/gunungs', [UserGunungController::class, 'index']);
        Route::get('/gunungs/{id}', [UserGunungController::class, 'show']);

        Route::get('/gunungs/{gunungId}/reviews', [ReviewController::class, 'gunungReviews']);
    });

Route::prefix('user')
    ->middleware(['auth:sanctum'])
    ->group(function () {
        Route::get('/requests', [UserAdminRequestController::class, 'index']);
        Route::post('/requests', [UserAdminRequestController::class, 'requestAdminGunung']);

        // belum ditest postman
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::get('/bookings/history', [BookingController::class, 'history']);
        Route::get('/bookings/{id}', [BookingController::class, 'show']);
        Route::post('/bookings/{id}/pay', [BookingController::class, 'pay']);
        Route::get('/bookings/{id}/payment-status', [BookingController::class, 'paymentStatus']);
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::patch('/bookings/{id}/cancel', [BookingController::class, 'cancel']);
        Route::patch('/bookings/{id}/reschedule', [BookingController::class, 'reschedule']);
        Route::get('/bookings/{id}/pdf', [BookingController::class, 'downloadPdf']);

        // Tracking GPS pendaki
        Route::get('/tracking/active', [UserTrackingController::class, 'active']);
        Route::post('/tracking/start', [UserTrackingController::class, 'start']);
        Route::post('/tracking/ping', [UserTrackingController::class, 'ping'])
            ->middleware('throttle:120,1');
        Route::post('/tracking/stop', [UserTrackingController::class, 'stop']);
        Route::get('/tracking/{id}', [UserTrackingController::class, 'show']);

        Route::post('/promos/validate', [UserPromoController::class, 'validatePromo'])
            ->middleware('throttle:30,1');

        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update'])
            ->middleware('throttle:10,1');
        // POST dipakai untuk multipart (PHP tidak memproses file pada PATCH/PUT).
        Route::match(['post', 'patch'], '/profile/foto', [ProfileController::class, 'uploadFoto'])
            ->middleware('throttle:10,1');
        Route::patch('/profile/change-password', [ProfileController::class, 'changePassword'])
            ->middleware('throttle:5,1');

        Route::post('/reviews', [ReviewController::class, 'store']);

        Route::get('/admin-requests', [
            UserAdminRequestController::class,
            'history',
        ]);
        Route::delete('/admin-requests/{id}', [
            UserAdminRequestController::class,
            'cancel',
        ]);

        Route::get('/chatbot/messages', [ChatbotController::class, 'index']);
        Route::post('/chatbot/messages', [ChatbotController::class, 'store']);
        Route::delete('/chatbot/messages', [ChatbotController::class, 'destroy']);

        Route::get('/recommendations', [RecommendationController::class, 'index']);
        Route::post('/recommendations/events', [RecommendationController::class, 'storeEvent']);
    });

// Notifications route
Route::prefix('notifications')
    ->middleware(['auth:sanctum'])
    ->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread-count', [NotificationController::class, 'unreadCount']);

        // Route statis harus didaftarkan sebelum route dinamis {id}.
        Route::post('/read-all', [NotificationController::class, 'readAll']);
        Route::delete('/clear-all', [NotificationController::class, 'clearAll']);

        Route::post('/device-token', [NotificationController::class, 'registerDevice']);
        Route::delete('/device-token', [NotificationController::class, 'unregisterDevice']);

        Route::post('/{id}/read', [NotificationController::class, 'read']);
        Route::post('/{id}/unread', [NotificationController::class, 'unread']);
        Route::delete('/{id}', [NotificationController::class, 'destroy']);
    });

// Midtrans route
// belum ditest postman
Route::post('/payment/callback', [PaymentCallbackController::class, 'handle']);

// basecamp
Route::prefix('user')
    ->group(function () {

        Route::get('/gunungs', [UserGunungController::class, 'index']);
        Route::get('/gunungs/{id}', [UserGunungController::class, 'show']);

        Route::get('/basecamps', [UserBasecampController::class, 'index']);
        Route::get('/basecamps/{id}', [UserBasecampController::class, 'show']);

        Route::get('/promos', [UserPromoController::class, 'index']);

        Route::get('/gunungs/{gunungId}/reviews', [ReviewController::class, 'gunungReviews']);
    });

// peralatan
Route::get('/basecamps/{basecampId}/peralatan', [PeralatanController::class, 'getByBasecamp']);
