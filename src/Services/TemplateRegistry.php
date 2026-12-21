<?php

declare(strict_types=1);

namespace MidadPDF\Services;

use InvalidArgumentException;
use MidadPDF\Exceptions\TemplateNotFoundException;

final class TemplateRegistry
{
    private array $templates = [];

    public function __construct()
    {
        $this->register(
            'blank',
            'midadpdf::templates.blank',
            [
                'name' => 'Blank Document',
                'description' => 'Basic blank document.',
                'category' => 'general',
            ]
        );

        $this->register(
            'invoice',
            'midadpdf::templates.invoice',
            [
                'name' => 'Invoice',
                'description' => 'Multilingual financial invoice.',
                'category' => 'financial',
            ]
        );

        $this->register(
            'quotation',
            'midadpdf::templates.quotation',
            [
                'name' => 'Quotation',
                'description' => 'Multilingual financial quotation.',
                'category' => 'financial',
            ]
        );

        $this->register(
            'purchase_order',
            'midadpdf::templates.purchase_order',
            [
                'name' => 'Purchase Order',
                'description' => 'Multilingual financial purchase order.',
                'category' => 'financial',
            ]
        );

        $this->register(
            'receipt_voucher',
            'midadpdf::templates.receipt_voucher',
            [
                'name' => 'Receipt Voucher',
                'description' => 'Multilingual financial receipt voucher.',
                'category' => 'financial',
            ]
        );

        $this->register(
            'official_letter',
            'midadpdf::templates.official_letter',
            [
                'name' => 'Official Letter',
                'description' => 'Multilingual formal business letter.',
                'category' => 'business',
            ]
        );

        $this->register(
            'business_report',
            'midadpdf::templates.business_report',
            [
                'name' => 'Business Report',
                'description' => 'Multilingual structured business report.',
                'category' => 'business',
            ]
        );


        $this->register(
            'meeting_minutes',
            'midadpdf::templates.meeting_minutes',
            [
                'name' => 'Meeting Minutes',
                'description' => 'Multilingual meeting minutes and action tracking.',
                'category' => 'business',
            ]
        );


        $this->register(
            'certificate',
            'midadpdf::templates.certificate',
            [
                'name' => 'Certificate',
                'description' => 'Multilingual certificate with recipient, issuer and signatures.',
                'category' => 'business',
            ]
        );

    }

    public function register(
        string $name,
        string $view,
        array $metadata = []
    ): void {
        $this->validateName($name);

        if (
            trim($view) === '' ||
            !preg_match(
                '/\A(?:[a-zA-Z0-9_-]+::)?[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*\z/',
                $view
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid template view.'
            );
        }

        if ($this->has($name)) {
            throw new InvalidArgumentException(
                'Template already registered: ' . $name
            );
        }

        $this->templates[$name] = [
            'id' => $name,
            'view' => $view,
            'name' => $metadata['name'] ?? $name,
            'description' => $metadata['description'] ?? '',
            'category' => $metadata['category'] ?? 'custom',
        ];
    }

    public function override(
        string $name,
        string $view
    ): void {
        $this->get($name);

        if (
            trim($view) === '' ||
            !preg_match(
                '/\A(?:[a-zA-Z0-9_-]+::)?[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*\z/',
                $view
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid template view.'
            );
        }

        $this->templates[$name]['view'] = $view;
    }

    public function has(string $name): bool
    {
        return isset($this->templates[$name]);
    }

    public function get(string $name): array
    {
        if (!$this->has($name)) {
            throw new TemplateNotFoundException(
                'Template not found: ' . $name
            );
        }

        return $this->templates[$name];
    }

    public function all(): array
    {
        return array_values($this->templates);
    }

    public function view(string $name): string
    {
        return $this->get($name)['view'];
    }

    private function validateName(string $name): void
    {
        if (!preg_match(
            '/\A[a-z][a-z0-9_-]{0,63}\z/',
            $name
        )) {
            throw new InvalidArgumentException(
                'Invalid template name.'
            );
        }
    }
}
