<?php

namespace App\Models;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'verification_code',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function verificationUrl(): string
    {
        return url('/certificates/verify/'.$this->verification_code);
    }

    /**
     * Render a crisp PNG/SVG QR code data URI encoding the public verification URL (Option A).
     */
    public function qrCodeDataUri(): string
    {
        $usePng = extension_loaded('gd');

        $options = new QROptions([
            'outputType' => $usePng ? QROutputInterface::GDIMAGE_PNG : QROutputInterface::MARKUP_SVG,
            'eccLevel' => EccLevel::M,
            'scale' => 8,
            'quietzoneSize' => 2,
            'imageBase64' => true,
        ]);

        return (new QRCode($options))->render($this->verificationUrl());
    }
}
