import { router } from '@inertiajs/react';
import { Trash2, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import { SettingsRow } from '@/components/settings-section';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { destroy, update } from '@/routes/team/logo';

/**
 * The team's logo as its customers see it, and where its owner uploads,
 * replaces or removes it. A picture is saved as soon as it is picked.
 */
export default function TeamLogoForm({
    teamName,
    logoUrl,
    canUpdate,
}: {
    teamName: string;
    logoUrl: string | null;
    canUpdate: boolean;
}) {
    const input = useRef<HTMLInputElement>(null);
    const [isSaving, setIsSaving] = useState(false);
    const [error, setError] = useState<string>();

    const options = {
        preserveScroll: true,
        onStart: () => {
            setIsSaving(true);
            setError(undefined);
        },
        onError: (errors: Record<string, string>) => setError(errors.logo),
        onFinish: () => setIsSaving(false),
    };

    const upload = (file: File | undefined) => {
        if (file) {
            router.post(
                update.url(),
                { logo: file },
                { ...options, forceFormData: true },
            );
        }
    };

    return (
        <SettingsRow
            label="Logo"
            description={
                canUpdate &&
                'Shown in the emails, invoices and other PDFs you send customers, and in their portal. PNG or JPG, up to 1 MB.'
            }
            error={error}
        >
            <div className="flex flex-wrap items-center gap-2">
                {/* On white, as it is in an email whatever the app's theme. */}
                <span className="mr-1 flex h-11 items-center rounded-md border bg-white px-2">
                    {logoUrl ? (
                        <img
                            src={logoUrl}
                            alt={`${teamName} logo`}
                            className="h-7 w-auto max-w-none rounded"
                        />
                    ) : (
                        <span className="px-1 text-sm text-neutral-500">
                            No logo
                        </span>
                    )}
                </span>
                {canUpdate && (
                    <>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isSaving}
                            onClick={() => input.current?.click()}
                        >
                            {isSaving ? <Spinner /> : <Upload />}
                            {logoUrl ? 'Replace' : 'Upload logo'}
                        </Button>
                        <input
                            ref={input}
                            type="file"
                            hidden
                            accept=".png,.jpg,.jpeg"
                            aria-label="Logo file"
                            onChange={(event) => {
                                upload(event.target.files?.[0]);
                                event.target.value = '';
                            }}
                        />
                        {logoUrl && (
                            <Button
                                type="button"
                                variant="ghost"
                                disabled={isSaving}
                                onClick={() =>
                                    router.delete(destroy.url(), options)
                                }
                            >
                                <Trash2 />
                                Remove
                            </Button>
                        )}
                    </>
                )}
            </div>
        </SettingsRow>
    );
}
