<?php

namespace Tests\Feature;

use App\Enums\MovementType;
use App\Enums\OrderStatus;
use App\Enums\StockTransferStatus;
use App\Models\Branch;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class InventorySchemaAndModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_eight_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('branches', [
            'id', 'code', 'name', 'address', 'phone_number', 'email',
            'total_employees', 'is_active', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('products', [
            'id', 'sku', 'name', 'brand', 'min_stock', 'cost_price',
            'selling_price', 'type', 'is_active', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('inventories', [
            'id', 'branch_id', 'product_id', 'qty_on_hand',
            'qty_in_transit', 'is_frozen', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('stock_movements', [
            'id', 'branch_id', 'product_id', 'inventory_id', 'qty_delta',
            'balance_after', 'movement_type', 'reference_type', 'reference_id',
            'notes', 'created_by', 'created_at',
        ]));
        $this->assertFalse(Schema::hasColumn('stock_movements', 'updated_at'));

        $this->assertTrue(Schema::hasColumns('stock_transfers', [
            'id', 'transfer_number', 'source_branch_id', 'destination_branch_id',
            'status', 'notes', 'dispatched_at', 'received_at', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('stock_transfer_items', [
            'id', 'stock_transfer_id', 'product_id', 'qty_requested',
            'qty_dispatched', 'qty_received', 'qty_discrepancy', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('orders', [
            'id', 'order_number', 'branch_id', 'status',
            'total_amount', 'notes', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('order_items', [
            'id', 'order_id', 'product_id', 'qty',
            'unit_price', 'subtotal', 'created_at', 'updated_at',
        ]));
    }

    public function test_enums_define_expected_cases(): void
    {
        $this->assertSame('adjustment', MovementType::ADJUSTMENT->value);
        $this->assertSame('requested', StockTransferStatus::REQUESTED->value);
        $this->assertSame('in_transit', StockTransferStatus::IN_TRANSIT->value);
        $this->assertSame('received', StockTransferStatus::RECEIVED->value);
        $this->assertSame('completed', OrderStatus::COMPLETED->value);
    }

    public function test_inventory_defaults_and_composite_unique_constraint(): void
    {
        $branch = $this->createBranch('BR-01', 'Main Branch');
        $product = $this->createProduct('SKU-001');

        $inventory = Inventory::create([
            'branch_id' => $branch->id,
            'product_id' => $product->id,
        ])->fresh();

        $this->assertSame(0, $inventory->qty_on_hand);
        $this->assertSame(0, $inventory->qty_in_transit);
        $this->assertFalse($inventory->is_frozen);
        $this->assertTrue($inventory->branch->is($branch));
        $this->assertTrue($inventory->product->is($product));

        $this->expectException(QueryException::class);

        Inventory::create([
            'branch_id' => $branch->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_stock_movement_is_immutable_and_supports_signed_qty_delta(): void
    {
        $user = User::factory()->create();
        $branch = $this->createBranch('BR-02', 'North Branch');
        $product = $this->createProduct('SKU-002');
        $inventory = Inventory::create([
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'qty_on_hand' => 10,
        ]);

        $movement = StockMovement::create([
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'inventory_id' => $inventory->id,
            'qty_delta' => -3,
            'balance_after' => 7,
            'movement_type' => MovementType::SALE_OUT,
            'reference_type' => Order::class,
            'reference_id' => 1,
            'notes' => 'Sold 3 units',
            'created_by' => $user->id,
        ]);

        $this->assertSame(-3, $movement->qty_delta);
        $this->assertSame(7, $movement->balance_after);
        $this->assertSame(MovementType::SALE_OUT, $movement->movement_type);
        $this->assertTrue($movement->creator->is($user));
        $this->assertTrue($user->stockMovements->contains($movement));
        $this->assertTrue($inventory->stockMovements->contains($movement));

        try {
            $movement->update(['notes' => 'Tampered']);
            $this->fail('Expected LogicException when updating StockMovement.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }

        try {
            $movement->delete();
            $this->fail('Expected LogicException when deleting StockMovement.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }
    }

    public function test_stock_transfer_and_items_relationships_and_cascade_delete(): void
    {
        $source = $this->createBranch('BR-SRC', 'Source Branch');
        $destination = $this->createBranch('BR-DST', 'Destination Branch');
        $product = $this->createProduct('SKU-003');

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-2026-0001',
            'source_branch_id' => $source->id,
            'destination_branch_id' => $destination->id,
            'status' => StockTransferStatus::IN_TRANSIT,
            'notes' => 'Restock shipment',
            'dispatched_at' => now(),
        ]);

        $item = StockTransferItem::create([
            'stock_transfer_id' => $transfer->id,
            'product_id' => $product->id,
            'qty_requested' => 20,
            'qty_dispatched' => 20,
            'qty_received' => 18,
            'qty_discrepancy' => -2,
        ]);

        $this->assertSame(StockTransferStatus::IN_TRANSIT, $transfer->status);
        $this->assertTrue($transfer->sourceBranch->is($source));
        $this->assertTrue($transfer->destinationBranch->is($destination));
        $this->assertTrue($source->outgoingStockTransfers->contains($transfer));
        $this->assertTrue($destination->incomingStockTransfers->contains($transfer));
        $this->assertTrue($transfer->items->contains($item));
        $this->assertTrue($item->stockTransfer->is($transfer));
        $this->assertTrue($item->product->is($product));
        $this->assertTrue($product->stockTransferItems->contains($item));

        $transfer->delete();

        $this->assertDatabaseMissing('stock_transfer_items', ['id' => $item->id]);
    }

    public function test_order_and_items_relationships_and_constraints(): void
    {
        $branch = $this->createBranch('BR-ORD', 'Order Branch');
        $product = $this->createProduct('SKU-004');

        $order = Order::create([
            'order_number' => 'ORD-2026-0001',
            'branch_id' => $branch->id,
            'status' => OrderStatus::COMPLETED,
            'total_amount' => '150000.00',
            'notes' => 'Walk-in customer',
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'qty' => 3,
            'unit_price' => '50000.00',
            'subtotal' => '150000.00',
        ]);

        $this->assertSame(OrderStatus::COMPLETED, $order->status);
        $this->assertSame('150000.00', $order->total_amount);
        $this->assertTrue($order->branch->is($branch));
        $this->assertTrue($branch->orders->contains($order));
        $this->assertTrue($order->items->contains($item));
        $this->assertTrue($item->order->is($order));
        $this->assertTrue($item->product->is($product));
        $this->assertTrue($product->orderItems->contains($item));

        try {
            $branch->delete();
            $this->fail('Expected QueryException due to RESTRICT FK on orders.branch_id.');
        } catch (QueryException) {
            $this->assertDatabaseHas('branches', ['id' => $branch->id]);
        }

        try {
            $product->delete();
            $this->fail('Expected QueryException due to RESTRICT FK on order_items.product_id.');
        } catch (QueryException) {
            $this->assertDatabaseHas('products', ['id' => $product->id]);
        }

        $order->delete();

        $this->assertDatabaseMissing('order_items', ['id' => $item->id]);
    }

    private function createBranch(string $code, string $name): Branch
    {
        return Branch::create([
            'code' => $code,
            'name' => $name,
            'address' => 'Jl. Sudirman No. 1',
            'phone_number' => '08123456789',
            'email' => strtolower($code).'@example.com',
            'total_employees' => 10,
            'is_active' => true,
        ]);
    }

    private function createProduct(string $sku): Product
    {
        return Product::create([
            'sku' => $sku,
            'name' => 'Product '.$sku,
            'brand' => 'BrandX',
            'min_stock' => 5,
            'cost_price' => '30000.00',
            'selling_price' => '50000.00',
            'type' => 'standard',
            'is_active' => true,
        ]);
    }
}
