<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin wrapper around Paystack's Transfer API (money going OUT to the
 * customer -- not the Charge API, which is for collecting payment). Runs
 * against Paystack's test mode via PAYSTACK_SECRET_KEY; see .env.example.
 */
class PaystackService
{
    private readonly string $secretKey;

    private readonly string $baseUrl;

    public function __construct(?string $secretKey = null, ?string $baseUrl = null)
    {
        // Not constructor-promoted: promotion assigns the property once
        // already, so reassigning it below (to fall back to config()) would
        // try to write to a readonly property a second time and fatal.
        $this->secretKey = $secretKey ?? config('services.paystack.secret');
        $this->baseUrl = $baseUrl ?? config('services.paystack.base_url');
    }

    /**
     * Create (or reuse a cached) Paystack transfer recipient for a user's
     * bank account. Paystack requires a recipient_code before you can
     * transfer to an account, and recipients can be reused indefinitely.
     */
    public function createOrGetRecipient(User $user): string
    {
        if ($user->paystack_recipient_code) {
            return $user->paystack_recipient_code;
        }

        $response = Http::withToken($this->secretKey)
            ->baseUrl($this->baseUrl)
            ->post('/transferrecipient', [
                'type' => 'nuban',
                'name' => $user->name,
                'account_number' => $user->bank_account_number,
                'bank_code' => $user->bank_code,
                'currency' => 'NGN',
            ])
            ->throw()
            ->json();

        $recipientCode = $response['data']['recipient_code'] ?? null;

        if (! $recipientCode) {
            throw new RuntimeException('Paystack did not return a recipient_code.');
        }

        $user->update(['paystack_recipient_code' => $recipientCode]);

        return $recipientCode;
    }

    /**
     * Initiate a transfer to a recipient. Returns Paystack's response payload.
     *
     * @return array<string, mixed>
     */
    public function initiateTransfer(string $recipientCode, int $amountKobo, string $reference): array
    {
        return Http::withToken($this->secretKey)
            ->baseUrl($this->baseUrl)
            ->post('/transfer', [
                'source' => 'balance',
                'amount' => $amountKobo,
                'recipient' => $recipientCode,
                'reason' => 'Badge unlocked cashback',
                'reference' => $reference,
            ])
            ->throw()
            ->json();
    }
}