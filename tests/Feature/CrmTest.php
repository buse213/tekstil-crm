<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CrmTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $sales;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->manager = User::where('role', User::ROLE_MANAGER)->firstOrFail();
        $this->sales = User::where('role', User::ROLE_SALES)->firstOrFail();

        // Testler gerçek ERP'ye gitmesin
        Http::preventStrayRequests();
    }

    private function customer(User $owner, ?string $taxNumber = '5555555555'): Customer
    {
        $customer = new Customer(['company_name' => 'Ege Moda', 'tax_number' => $taxNumber]);
        $customer->owner()->associate($owner)->save();

        return $customer;
    }

    private function quote(Customer $customer, array $item = [], string $currency = 'TRY'): Quote
    {
        $opportunity = Opportunity::create(['customer_id' => $customer->id, 'title' => 'Tişört']);

        $this->actingAs($this->sales)->post(route('quotes.store', $opportunity), [
            'currency' => $currency,
            'valid_until' => today()->addDays(10)->format('Y-m-d'),
            'items' => [array_replace([
                'sku' => 'TSH-001-M-SYH', 'product' => 'Tişört', 'quantity' => 50, 'unit' => 'adet', 'unit_price' => 250.50,
            ], $item)],
        ])->assertSessionHasNoErrors();

        return $opportunity->quotes()->firstOrFail();
    }

    private function approve(Quote $quote): void
    {
        foreach (['gonderildi', 'onaylandi'] as $status) {
            $this->patch(route('quotes.status', $quote), ['status' => $status])->assertSessionHasNoErrors();
        }
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/panel');
        $this->get('/panel')->assertRedirect(route('login'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->sales->forceFill(['is_active' => false])->save();

        $this->post('/giris', ['email' => $this->sales->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_sales_user_cannot_reach_others_records(): void
    {
        $customer = $this->customer($this->manager);
        $opportunity = Opportunity::create(['customer_id' => $customer->id, 'title' => 'Gizli']);

        $this->actingAs($this->sales);
        $this->get(route('customers.index'))->assertOk()->assertDontSee('Ege Moda');
        $this->get(route('customers.show', $customer))->assertForbidden();
        $this->get(route('opportunities.show', $opportunity))->assertForbidden();
        $this->patchJson(route('opportunities.move', $opportunity), ['stage' => 'kazanildi'])->assertForbidden();
        $this->post(route('opportunities.store'), [
            'customer_id' => $customer->id, 'title' => 'x', 'stage' => 'yeni', 'estimated_amount' => 1,
        ])->assertSessionHasErrors('customer_id');
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_sales_user_cannot_delete_or_reassign_customer(): void
    {
        $customer = $this->customer($this->sales);

        $this->actingAs($this->sales)->delete(route('customers.destroy', $customer))->assertForbidden();
        $this->put(route('customers.update', $customer), [
            'company_name' => 'Yeni Ad', 'status' => 'aktif', 'user_id' => $this->manager->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->sales->id, $customer->fresh()->user_id);
    }

    public function test_quote_flow_moves_opportunity_and_activates_customer(): void
    {
        Http::fake(['*/products' => Http::response(['data' => []])]);
        $quote = $this->quote($this->customer($this->sales));
        $this->assertSame('12525.00', $quote->total);

        $this->patch(route('quotes.status', $quote), ['status' => 'onaylandi'])->assertSessionHasErrors('status');
        $this->approve($quote);

        $opportunity = $quote->opportunity->fresh();
        $this->assertSame('kazanildi', $opportunity->stage);
        $this->assertNotNull($opportunity->closed_at);
        $this->assertSame('aktif', $opportunity->customer->status);
        $this->get(route('quotes.edit', $quote))->assertForbidden();
    }

    public function test_customer_with_approved_quote_cannot_be_deleted(): void
    {
        $customer = $this->customer($this->sales);
        $quote = $this->quote($customer);

        $this->approve($quote);
        $this->actingAs($this->manager)->delete(route('customers.destroy', $customer))->assertSessionHasErrors('customer');
        $this->assertModelExists($customer);
        $this->assertModelExists($quote);

        $other = $this->customer($this->sales, '6666666666');
        $this->delete(route('customers.destroy', $other))->assertSessionHasNoErrors();
        $this->assertModelMissing($other);
    }

    public function test_approved_quote_is_sent_to_erp_once(): void
    {
        Http::fake(['*/sales-orders' => Http::response(['number' => '1000001'], 201)]);
        $quote = $this->quote($this->customer($this->sales));

        $this->post(route('quotes.erp', $quote))->assertSessionHasErrors('erp'); // henüz onaysız
        $this->approve($quote);
        $this->post(route('quotes.erp', $quote))->assertSessionHasNoErrors();
        $this->post(route('quotes.erp', $quote))->assertSessionHasNoErrors();

        $this->assertSame('1000001', $quote->fresh()->erp_order_no);
        Http::assertSentCount(1);
    }

    public function test_unsuitable_quotes_are_not_sent_to_erp(): void
    {
        Http::fake();

        foreach ([
            $this->quote($this->customer($this->sales, null)),
            $this->quote($this->customer($this->sales, '1111111111'), ['sku' => null]),
            $this->quote($this->customer($this->sales, '2222222222'), ['quantity' => 1.5]),
            $this->quote($this->customer($this->sales, '3333333333'), [], 'USD'),
        ] as $quote) {
            $this->approve($quote);
            $this->post(route('quotes.erp', $quote))->assertSessionHasErrors('erp');
        }

        Http::assertNothingSent();
    }

    public function test_dashboard_totals(): void
    {
        $customer = $this->customer($this->sales);

        foreach ([['yeni', 100], ['teklif', 250], ['kazanildi', 400], ['kaybedildi', 50]] as [$stage, $amount]) {
            Opportunity::create([
                'customer_id' => $customer->id, 'title' => $stage, 'stage' => $stage, 'estimated_amount' => $amount,
            ]);
        }

        $this->actingAs($this->sales)->get(route('dashboard'))
            ->assertViewHas('openCount', 2)
            ->assertViewHas('openAmount', 350.0)
            ->assertViewHas('wonThisMonth', 400.0)
            ->assertViewHas('winRate', 50.0);
    }

    public function test_all_screens_open(): void
    {
        Http::fake(['*/products' => Http::response(['data' => [['sku' => 'A', 'name' => 'Ürün', 'price' => '10.00']]])]);
        $customer = $this->customer($this->sales);
        $quote = $this->quote($customer);

        $this->post(route('activities.store', $customer), [
            'type' => 'arama', 'description' => 'Fiyat soruldu', 'remind_at' => today()->format('Y-m-d'),
        ])->assertSessionHasNoErrors();
        $this->post(route('samples.store', $quote->opportunity), ['fabric' => 'Pamuk'])->assertSessionHasNoErrors();
        $this->post(route('contacts.store', $customer), ['name' => 'Ayşe'])->assertSessionHasNoErrors();

        foreach ([$this->sales, $this->manager] as $user) {
            $this->actingAs($user);
            $this->get(route('dashboard'))->assertOk()->assertSee('Fiyat soruldu');

            foreach ([
                route('customers.index', ['q' => 'Ege', 'status' => 'aday']), route('customers.create'),
                route('customers.show', $customer), route('customers.edit', $customer),
                route('opportunities.index'), route('opportunities.create'),
                route('opportunities.show', $quote->opportunity), route('opportunities.edit', $quote->opportunity),
                route('quotes.create', $quote->opportunity), route('quotes.show', $quote), route('quotes.edit', $quote),
            ] as $url) {
                $this->get($url)->assertOk();
            }
        }

        $this->get(route('users.index'))->assertOk();
    }
}
