<?php

declare(strict_types=1);

namespace App\Services\Contact\DTO;

use App\Http\Requests\Site\Contact\StoreContactMessageRequest;

readonly class ContactMessageDTO
{
    public function __construct(
        public string $name,
        public string $phone,
        public string $message,
        public ?int $cityId = null,
        public ?string $subject = null,
        public ?string $email = null,
    ) {
    }

    public static function fromRequest(StoreContactMessageRequest $request): self
    {
        $validated = $request->validated();

        return new self(
            name: (string) $validated['name'],
            phone: (string) $validated['phone'],
            message: (string) $validated['message'],
            cityId: isset($validated['city_id']) ? (int) $validated['city_id'] : null,
            subject: $validated['subject'] ?? null,
            email: $validated['email'] ?? null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'code' => 'MSG-' . random_int(10000, 99999),
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'message' => $this->message,
            'city_id' => $this->cityId,
            'subject' => $this->subject,
        ];
    }
}
