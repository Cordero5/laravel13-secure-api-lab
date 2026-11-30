<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $paymentService)
    {
    }

    public function index(Request $request)
    {
        // A tenant only ever sees their own ledger.
        $tenant = $request->user()->tenant;

        if (!$tenant) {
            return response()->json(['data' => []], 200);
        }

        return response()->json($this->paymentService->forTenant($tenant), 200);
    }

    public function store(Request $request)
    {
        $data = $this->paymentService->validated($request->all());
        $payment = $this->paymentService->create($data);

        return response()->json([
            'message' => 'Payment recorded successfully',
            'payment' => $payment->load('tenant:id,name'),
        ], 201);
    }

    public function show(Request $request, Payment $payment)
    {
        if ($request->user()->role !== 'admin' && $request->user()->tenant?->id !== $payment->tenant_id) {
            return response()->json(['message' => 'Not allowed to view this record.'], 403);
        }

        return response()->json($this->paymentService->show($payment), 200);
    }

    public function update(Request $request, Payment $payment)
    {
        $data = $this->paymentService->validated($request->all(), true);
        $this->paymentService->update($payment, $data);

        return response()->json([
            'message' => 'Payment updated successfully',
            'payment' => $payment,
        ], 200);
    }

    public function destroy(Payment $payment)
    {
        $this->paymentService->destroy($payment);

        return response()->json(['message' => 'Payment deleted successfully'], 200);
    }
}
