<?php

namespace Tests\Feature\Loyalty;

use App\Actions\Loyalty\GenerateQrSvg;
use App\Actions\Shift\OpenShift;
use App\Enums\Level;
use App\Enums\RedemptionStatus;
use App\Livewire\Cashier\CartPanel;
use App\Livewire\Cashier\MemberPicker;
use App\Livewire\Cashier\PaymentPanel;
use App\Livewire\Cashier\Redemptions as CashierRedemptions;
use App\Livewire\Management\Members\Index as OwnerMembersIndex;
use App\Models\Member;
use App\Models\Product;
use App\Models\Redemption;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class QrMemberAndScannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_home_renders_svg_qr_containing_only_member_code_in_black_on_white(): void
    {
        $member = Member::factory()->silver(transactions: 12, points: 240)->create([
            'name' => 'Rahmawati Gorontalo',
            'phone' => '081277889900',
            'member_code' => 'WLT-QR9001',
        ]);

        $svg = app(GenerateQrSvg::class)->execute($member->member_code);
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('fill="#ffffff"', $svg);
        $this->assertStringNotContainsString($member->name, $svg);
        $this->assertStringNotContainsString($member->phone, $svg);

        $this->actingAs($member, 'member')
            ->get('/member')
            ->assertOk()
            ->assertSee('QR Identitas Member')
            ->assertSee('WLT-QR9001')
            ->assertSee('<svg', false);

        $this->expectException(InvalidArgumentException::class);
        app(GenerateQrSvg::class)->execute('081277889900-Rahmawati');
    }

    public function test_owner_can_view_member_qr_from_member_list_and_invalid_id_is_validated(): void
    {
        $owner = User::factory()->pemilik()->create();
        $member = Member::factory()->create([
            'name' => 'Ilham Karawo',
            'phone' => '081266554433',
            'member_code' => 'WLT-OWN123',
        ]);

        $this->actingAs($owner)
            ->get('/pemilik/member')
            ->assertOk()
            ->assertSee('Lihat QR');

        $this->actingAs($owner);

        Livewire::test(OwnerMembersIndex::class)
            ->call('showMemberQr', $member->id)
            ->assertSet('qrMemberId', $member->id)
            ->assertDispatched('open-confirm-modal', name: 'qr-member-pemilik')
            ->assertSee('WLT-OWN123')
            ->assertSee('<svg', false);

        Livewire::test(OwnerMembersIndex::class)
            ->call('showMemberQr', 0)
            ->assertHasErrors(['memberId'])
            ->assertSee('Member yang dipilih tidak ditemukan.');

        Livewire::test(OwnerMembersIndex::class)
            ->call('showMemberQr', 999999)
            ->assertHasErrors(['memberId'])
            ->assertSee('Member yang dipilih tidak ditemukan.');
    }

    public function test_cashier_attaches_member_via_qr_completes_sale_and_manual_phone_still_works(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);

        $memberQr = Member::factory()->bronze(transactions: 2, points: 50)->create([
            'name' => 'Ayu Scan QR',
            'phone' => '081211112222',
            'member_code' => 'WLT-SCAN01',
        ]);
        $memberManual = Member::factory()->silver(transactions: 14, points: 300)->create([
            'name' => 'Budi Manual HP',
            'phone' => '081233334444',
            'member_code' => 'WLT-MANU02',
        ]);
        $product = Product::factory()->create(['name' => 'Dompet Karawo', 'price' => 80000, 'stock' => 10]);

        $this->actingAs($cashier);

        Livewire::test(MemberPicker::class)
            ->call('attachByQrCode', '  wlt-scan01  ')
            ->assertHasNoErrors()
            ->assertSee('Ayu Scan QR')
            ->assertSee('081211112222')
            ->assertSee('Lepas Member');

        Livewire::test(CartPanel::class)->call('addItem', $product->id, null);

        Livewire::test(PaymentPanel::class)
            ->set('amountPaidInput', '100000')
            ->call('pay')
            ->assertHasNoErrors()
            ->assertDispatched('sale-completed');

        $transaction = Transaction::query()->latest('id')->firstOrFail();
        $this->assertSame($memberQr->id, $transaction->member_id);
        $this->assertSame(80, $transaction->points_earned);
        $this->assertSame(130, $memberQr->fresh()->points_balance);
        $this->assertSame(3, $memberQr->fresh()->total_transactions);

        // Pastikan jalur manual nomor HP tetap berfungsi penuh sesudah penjualan pertama.
        Livewire::test(MemberPicker::class)
            ->call('resetPicker')
            ->set('phoneInput', '081233334444')
            ->call('searchByPhone')
            ->assertHasNoErrors()
            ->assertSee('Budi Manual HP');
    }

    public function test_member_qr_scan_validates_spoofed_input_and_enforces_rate_limit(): void
    {
        $cashier = User::factory()->kasir()->create();
        app(OpenShift::class)->execute($cashier);
        RateLimiter::clear('cashier-member-search:' . $cashier->id);

        $this->actingAs($cashier);

        Livewire::test(MemberPicker::class)
            ->call('attachByQrCode', '   ')
            ->assertHasErrors(['memberCode'])
            ->assertSee('Kode QR member kosong.');

        // Payload QR palsu yang menyisipkan JSON saldo ditolak di validasi server (K2, K3).
        Livewire::test(MemberPicker::class)
            ->call('attachByQrCode', '{"member_code":"WLT-SCAN01","points_balance":999999}')
            ->assertHasErrors(['memberCode'])
            ->assertSee('Format kode QR member tidak dikenali.');

        Livewire::test(MemberPicker::class)
            ->call('attachByQrCode', 'WLT-TIDAK9')
            ->assertHasErrors(['memberCode'])
            ->assertSee('Kode member WLT-TIDAK9 tidak ditemukan.');

        // 1 percobaan di atas sudah tercatat; 29 percobaan lagi menggenapkan batas 30/menit (K12).
        for ($i = 0; $i < 29; $i++) {
            Livewire::test(MemberPicker::class)->call('attachByQrCode', 'WLT-TIDAK9');
        }

        Livewire::test(MemberPicker::class)
            ->call('attachByQrCode', 'WLT-TIDAK9')
            ->assertHasErrors(['memberCode'])
            ->assertSee('Terlalu banyak pencarian member. Coba lagi dalam');
    }

    public function test_cashier_loads_voucher_via_qr_scan_and_manual_voucher_input_still_works(): void
    {
        $cashier = User::factory()->kasir()->create();
        RateLimiter::clear('cashier-voucher-lookup:' . $cashier->id);

        $member = Member::factory()->gold(35, 500)->create(['name' => 'Siti Voucher QR']);
        $reward = Product::factory()->redeemable(100)->create([
            'name' => 'Kipas Anyam Hadiah',
            'min_level' => Level::Bronze,
            'stock' => 5,
        ]);
        $qrVoucher = Redemption::factory()->create([
            'code' => 'WLT-VQR001',
            'member_id' => $member->id,
            'product_id' => $reward->id,
            'points_spent' => 100,
        ]);
        $manualVoucher = Redemption::factory()->create([
            'code' => 'WLT-VMAN02',
            'member_id' => $member->id,
            'product_id' => $reward->id,
            'points_spent' => 100,
        ]);

        $this->actingAs($cashier);

        Livewire::test(CashierRedemptions::class)
            ->call('scanVoucherQr', '  wlt-vqr001 ')
            ->assertHasNoErrors()
            ->assertSet('activeRedemptionId', $qrVoucher->id)
            ->assertSee('Siti Voucher QR')
            ->assertSee('Kipas Anyam Hadiah')
            ->call('processActiveRedemption')
            ->assertSee('berhasil diproses');

        $this->assertSame(RedemptionStatus::Terpakai, $qrVoucher->fresh()->status);
        $this->assertSame(400, $member->fresh()->points_balance);

        // Scan ulang voucher yang sudah terpakai ditolak server, dan kode teks manual tetap jalan.
        Livewire::test(CashierRedemptions::class)
            ->call('scanVoucherQr', 'WLT-VQR001')
            ->assertHasErrors(['voucherCodeInput'])
            ->assertSee('berstatus Terpakai');

        Livewire::test(CashierRedemptions::class)
            ->call('scanVoucherQr', 'https://palsu.example/WLT-VMAN02')
            ->assertHasErrors(['voucherCodeInput'])
            ->assertSee('Kode voucher paling banyak 20 karakter.');

        Livewire::test(CashierRedemptions::class)
            ->set('voucherCodeInput', 'WLT-VMAN02')
            ->call('lookupVoucher')
            ->assertHasNoErrors()
            ->assertSet('activeRedemptionId', $manualVoucher->id)
            ->call('processActiveRedemption')
            ->assertSee('berhasil diproses');

        $this->assertSame(RedemptionStatus::Terpakai, $manualVoucher->fresh()->status);
        $this->assertSame(300, $member->fresh()->points_balance);
    }

    public function test_qr_scanner_module_is_loaded_only_on_active_cashier_scanning_pages(): void
    {
        $this->withVite();

        $owner = User::factory()->pemilik()->create();
        $cashierWithShift = User::factory()->kasir()->create();
        $cashierNoShift = User::factory()->kasir()->create();
        $member = Member::factory()->create();
        app(OpenShift::class)->execute($cashierWithShift);

        $this->actingAs($cashierWithShift)
            ->get('/kasir/transaksi')
            ->assertOk()
            ->assertSee('qr-scanner', false)
            ->assertSee('id="qr-reader-member"', false)
            ->assertSee('Scan QR Member')
            ->assertSee('name="phoneInput"', false);

        $this->actingAs($cashierWithShift)
            ->get('/kasir/penukaran')
            ->assertOk()
            ->assertSee('qr-scanner', false)
            ->assertSee('id="qr-reader-voucher"', false)
            ->assertSee('Scan QR Voucher')
            ->assertSee('name="voucherCodeInput"', false);

        // Halaman tanpa pemindai QR tidak boleh memuat bundel html5-qrcode / qr-scanner.js (Bagian 2, C10).
        $this->actingAs($cashierNoShift)
            ->get('/kasir/transaksi')
            ->assertOk()
            ->assertDontSee('qr-scanner', false);

        $this->actingAs($cashierWithShift)
            ->get('/kasir')
            ->assertOk()
            ->assertDontSee('qr-scanner', false);

        $this->actingAs($owner)
            ->get('/pemilik/member')
            ->assertOk()
            ->assertDontSee('qr-scanner', false);

        $this->logoutAllGuards();
        $this->actingAs($member, 'member')
            ->get('/member')
            ->assertOk()
            ->assertDontSee('qr-scanner', false);

        $this->logoutAllGuards();
        $this->get('/login')->assertOk()->assertDontSee('qr-scanner', false);
    }

    public function test_unauthorized_actors_are_forbidden_from_qr_actions(): void
    {
        $owner = User::factory()->pemilik()->create();
        $cashier = User::factory()->kasir()->create();
        $inactiveCashier = User::factory()->kasir()->inactive()->create();
        $member = Member::factory()->create();

        // Tamu ditolak saat mencoba me-mount komponen QR kasir maupun pemilik.
        Livewire::test(MemberPicker::class)->assertForbidden();
        Livewire::test(CashierRedemptions::class)->assertForbidden();
        Livewire::test(OwnerMembersIndex::class)->assertForbidden();

        // Member tidak boleh membuka komponen QR kasir maupun pemilik.
        $this->actingAs($member, 'member');
        Livewire::test(MemberPicker::class)->assertForbidden();
        Livewire::test(CashierRedemptions::class)->assertForbidden();
        Livewire::test(OwnerMembersIndex::class)->assertForbidden();
        $this->logoutAllGuards();

        // Pemilik ditolak dari komponen kasir; kasir & kasir nonaktif ditolak dari komponen di luar haknya.
        $this->actingAs($owner, 'web');
        Livewire::test(MemberPicker::class)->assertForbidden();
        Livewire::test(CashierRedemptions::class)->assertForbidden();

        $this->actingAs($cashier, 'web');
        Livewire::test(OwnerMembersIndex::class)->assertForbidden();

        $this->actingAs($inactiveCashier, 'web');
        Livewire::test(MemberPicker::class)->assertForbidden();
        Livewire::test(CashierRedemptions::class)->assertForbidden();

        // Verifikasi juga otorisasi baris pertama aksi QR saat sesi berubah di tengah jalan (K1).
        $this->actingAs($cashier, 'web');
        $picker = Livewire::test(MemberPicker::class);
        $redemptions = Livewire::test(CashierRedemptions::class);
        $this->actingAs($owner, 'web');
        $picker->call('attachByQrCode', $member->member_code)->assertForbidden();
        $redemptions->call('scanVoucherQr', 'WLT-AB12CD')->assertForbidden();

        $ownerList = Livewire::test(OwnerMembersIndex::class);
        $this->actingAs($cashier, 'web');
        $ownerList->call('showMemberQr', $member->id)->assertForbidden();
    }

    private function logoutAllGuards(): void
    {
        auth()->guard('web')->logout();
        auth()->guard('member')->logout();
    }
}
