import {
    SettingsHeader,
    SettingsRow,
    SettingsSection,
} from '@/components/settings-section';
import { Building2, Check } from 'lucide-react';
import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import UpdateBillingDetailsController from '@/actions/App/Team/Controllers/UpdateBillingDetailsController';
import { SubmitButton } from '@/components/submit-button';
import TaxIdInputs from '@/components/tax-id-inputs';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { TeamBilling } from '@/types';

/**
 * What invoice numbers start with, previewed as the next invoice would
 * show it.
 */
function InvoicePrefixField({
    defaultValue,
    error,
}: {
    defaultValue: string;
    error?: string;
}) {
    const [prefix, setPrefix] = useState(defaultValue);

    return (
        <SettingsRow
            label="Invoice number prefix"
            htmlFor="invoice_prefix"
            description={
                <>
                    Invoices are numbered like{' '}
                    <span className="font-mono text-foreground">
                        {prefix}0042
                    </span>
                    . Leave it blank for plain numbers. Invoices already drafted
                    keep the prefix they were made with.
                </>
            }
            error={error}
        >
            <Input
                id="invoice_prefix"
                name="invoice_prefix"
                value={prefix}
                onChange={(event) => setPrefix(event.target.value)}
                maxLength={12}
                className="w-40"
            />
        </SettingsRow>
    );
}

export default function Billing({
    teamName,
    billing,
}: {
    teamName: string;
    billing: TeamBilling;
}) {
    return (
        <>
            <Head title="Billing details" />

            <SettingsHeader
                icon={Building2}
                title="Billing details"
                description="Who your invoices are from. These show at the top of every invoice and its PDF."
            />
            <Form
                {...UpdateBillingDetailsController.form()}
                options={{ preserveScroll: true }}
                className="flex flex-col gap-8"
            >
                {({ processing, errors }) => (
                    <>
                        <SettingsSection
                            title="Your business"
                            description="What customers see at the top of an invoice."
                        >
                            <SettingsRow
                                label="Business name"
                                htmlFor="billing_name"
                                description={
                                    <>
                                        Your registered or trading name. Leave
                                        it blank to use your team name,{' '}
                                        {teamName}.
                                    </>
                                }
                                error={errors.billing_name}
                            >
                                <Input
                                    id="billing_name"
                                    name="billing_name"
                                    defaultValue={billing.billing_name ?? ''}
                                    placeholder={teamName}
                                />
                            </SettingsRow>
                            <SettingsRow
                                label="Tax ID"
                                htmlFor="tax_id"
                                description={
                                    <>
                                        Name it the way your country does, e.g.
                                        ABN, VAT or GST No. With a tax ID,
                                        invoices that charge tax are headed “Tax
                                        invoice” (“VAT invoice” for VAT).
                                    </>
                                }
                                error={errors.tax_id_label ?? errors.tax_id}
                            >
                                <TaxIdInputs
                                    labelInput={{
                                        name: 'tax_id_label',
                                        defaultValue:
                                            billing.tax_id_label ?? '',
                                    }}
                                    idInput={{
                                        id: 'tax_id',
                                        name: 'tax_id',
                                        defaultValue: billing.tax_id ?? '',
                                    }}
                                />
                            </SettingsRow>
                            <SettingsRow
                                label="Email"
                                htmlFor="billing_email"
                                error={errors.billing_email}
                            >
                                <Input
                                    id="billing_email"
                                    name="billing_email"
                                    type="email"
                                    defaultValue={billing.billing_email ?? ''}
                                    placeholder="accounts@example.com"
                                />
                            </SettingsRow>
                            <SettingsRow
                                label="Phone"
                                htmlFor="billing_phone"
                                error={errors.billing_phone}
                            >
                                <Input
                                    id="billing_phone"
                                    name="billing_phone"
                                    type="tel"
                                    defaultValue={billing.billing_phone ?? ''}
                                />
                            </SettingsRow>
                            <SettingsRow
                                label="Address"
                                htmlFor="billing_address"
                                error={errors.billing_address}
                            >
                                <Textarea
                                    id="billing_address"
                                    name="billing_address"
                                    rows={3}
                                    defaultValue={billing.billing_address ?? ''}
                                />
                            </SettingsRow>
                        </SettingsSection>
                        <SettingsSection
                            title="Getting paid"
                            description="How customers pay you, and how long they have."
                        >
                            <SettingsRow
                                label="How to pay"
                                htmlFor="payment_details"
                                description={
                                    <>
                                        Bank details or a payment link. Shown on
                                        invoices that are still to be paid.
                                    </>
                                }
                                error={errors.payment_details}
                            >
                                <Textarea
                                    id="payment_details"
                                    name="payment_details"
                                    rows={4}
                                    defaultValue={billing.payment_details ?? ''}
                                    placeholder={
                                        'Bank: …\nAccount name: …\nAccount number: …'
                                    }
                                />
                            </SettingsRow>
                            <SettingsRow
                                label="BPAY biller code"
                                htmlFor="bpay_biller_code"
                                description={
                                    <>
                                        From your bank, if customers can pay you
                                        by BPAY. Invoices then show it with each
                                        customer’s reference number, and BPAY
                                        payments match to them on import.
                                    </>
                                }
                                error={errors.bpay_biller_code}
                            >
                                <Input
                                    id="bpay_biller_code"
                                    name="bpay_biller_code"
                                    inputMode="numeric"
                                    defaultValue={
                                        billing.bpay_biller_code ?? ''
                                    }
                                    className="max-w-40 font-mono"
                                />
                            </SettingsRow>
                            <SettingsRow
                                label="Days to pay"
                                htmlFor="days_to_pay"
                                description={
                                    <>
                                        How long after an invoice is issued it
                                        is due. A company can have its own in
                                        its settings.
                                    </>
                                }
                                error={errors.days_to_pay}
                            >
                                <Input
                                    id="days_to_pay"
                                    name="days_to_pay"
                                    type="number"
                                    min={0}
                                    max={365}
                                    defaultValue={billing.days_to_pay}
                                    className="max-w-28"
                                    required
                                />
                            </SettingsRow>
                        </SettingsSection>
                        <SettingsSection title="Invoice numbers">
                            <InvoicePrefixField
                                defaultValue={billing.invoice_prefix}
                                error={errors.invoice_prefix}
                            />
                        </SettingsSection>
                        <div className="flex justify-end">
                            <SubmitButton icon={Check} processing={processing}>
                                Save
                            </SubmitButton>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}
