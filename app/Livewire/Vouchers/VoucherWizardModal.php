<?php

namespace App\Livewire\Vouchers;

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Transaction;
use App\Models\Voucher;
use App\Services\VoucherTemplateService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;

class VoucherWizardModal extends Component
{
    public bool $isOpen = false;
    public int $step = 1;
    public array $transaction = [];
    public ?string $recommendedCategory = null;
    public ?string $selectedTemplateId = null;
    public array $templateData = [];
    public array $previewRows = [];
    public string $description = '';

    protected VoucherTemplateService $templateService;

    public function boot()
    {
        $this->templateService = new VoucherTemplateService();
    }

    #[On('open-voucher-wizard')]
    public function open(array $transaction): void
    {
        $this->resetWizard();
        $this->isOpen = true;
        $this->transaction = $transaction;
        $this->step = 1;
        $this->recommendedCategory = $this->templateService->suggestCategory($transaction);
        $this->description = $transaction['description'] ?? '';
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetWizard();
    }

    public function resetWizard(): void
    {
        $this->step = 1;
        $this->transaction = [];
        $this->recommendedCategory = null;
        $this->selectedTemplateId = null;
        $this->templateData = [];
        $this->previewRows = [];
        $this->description = '';
    }

    public function selectTemplate(string $templateId): void
    {
        $this->selectedTemplateId = $templateId;
        $this->templateData = [];
        $this->step = 2;
    }

    public function goBack(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function generatePreview(): void
    {
        $template = $this->templateService->getTemplate($this->selectedTemplateId);

        if (!$template) {
            return;
        }

        // Validate sum for templates with questions
        if ($this->selectedTemplateId === 'tax_payment') {
            $sum = ($this->templateData['employer_contributions'] ?? 0) +
                   ($this->templateData['withheld_tax'] ?? 0) +
                   ($this->templateData['vat_payment'] ?? 0) +
                   ($this->templateData['preliminary_tax'] ?? 0);

            $expectedSum = abs($this->transaction['amount']);

            if (abs($sum - $expectedSum) > 0.01) {
                $this->addError('sum', 'Summan av delbeloppen måste matcha transaktionsbeloppet (' . number_format($expectedSum, 2, ',', ' ') . ' kr)');
                return;
            }
        }

        if ($this->selectedTemplateId === 'back_taxes') {
            $sum = ($this->templateData['original_amount'] ?? 0) +
                   ($this->templateData['interest'] ?? 0) +
                   ($this->templateData['fees'] ?? 0);

            $expectedSum = abs($this->transaction['amount']);

            if (abs($sum - $expectedSum) > 0.01) {
                $this->addError('sum', 'Summan av delbeloppen måste matcha transaktionsbeloppet (' . number_format($expectedSum, 2, ',', ' ') . ' kr)');
                return;
            }
        }

        $data = array_merge($this->templateData, [
            'amount' => $this->transaction['amount'],
            'bank_account' => '1930',
        ]);

        $this->previewRows = $this->templateService->generateVoucherRows($this->selectedTemplateId, $data);
        $this->step = 3;
    }

    public function save(): void
    {
        if (empty($this->previewRows)) {
            return;
        }

        $organizationId = session('current_organization_id');
        $fiscalYearId = session('current_fiscal_year_id');

        $fiscalYear = FiscalYear::find($fiscalYearId);

        if (!$fiscalYear || $fiscalYear->is_locked) {
            $this->addError('save', 'Räkenskapsåret är låst eller saknas.');
            return;
        }

        DB::transaction(function () use ($organizationId, $fiscalYearId) {
            // Get next voucher number
            $maxNumber = Voucher::where('organization_id', $organizationId)
                ->where('fiscal_year_id', $fiscalYearId)
                ->max('voucher_number') ?? 0;

            $voucher = Voucher::create([
                'organization_id' => $organizationId,
                'fiscal_year_id' => $fiscalYearId,
                'voucher_number' => $maxNumber + 1,
                'date' => $this->transaction['date'],
                'description' => $this->description,
            ]);

            foreach ($this->previewRows as $row) {
                $account = Account::where('organization_id', $organizationId)
                    ->where('number', $row['account_number'])
                    ->first();

                if ($account) {
                    Transaction::create([
                        'voucher_id' => $voucher->id,
                        'account_id' => $account->id,
                        'debit' => $row['debit'],
                        'credit' => $row['credit'],
                    ]);
                }
            }
        });

        $this->dispatch('voucher-created');
        $this->close();
    }

    public function getSelectedTemplate(): ?array
    {
        if (!$this->selectedTemplateId) {
            return null;
        }

        return $this->templateService->getTemplate($this->selectedTemplateId);
    }

    public function render()
    {
        $templateService = new VoucherTemplateService();

        return view('livewire.vouchers.voucher-wizard-modal', [
            'categories' => $templateService->getCategories(),
            'categoryNames' => $templateService->getCategoryNames(),
            'templatesByCategory' => collect($templateService->getCategories())
                ->mapWithKeys(fn($cat) => [$cat => $templateService->getTemplatesForCategory($cat)])
                ->toArray(),
            'selectedTemplate' => $this->getSelectedTemplate(),
        ]);
    }
}
