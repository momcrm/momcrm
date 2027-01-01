import { useForm } from '@inertiajs/react';
import { Check } from 'lucide-react';
import UpdateSecretConfirmationController from '@/actions/App/Team/Controllers/UpdateSecretConfirmationController';
import { useConfirmIdentity } from '@/components/auth/confirm-identity-dialog';
import NativeSelect from '@/components/native-select';
import { SettingsRow } from '@/components/settings-section';
import { SubmitButton } from '@/components/submit-button';

export type SecretConfirmation = {
    /** Null when the team uses the server's time. */
    minutes: number | null;
    options: number[];
    /** The server's time in words, such as "10 minutes". */
    server_duration: string;
};

/**
 * How long people can reveal the team's secrets after confirming it's them.
 */
export default function SecretConfirmationForm({
    secretConfirmation: { minutes, options, server_duration },
    canUpdate,
}: {
    secretConfirmation: SecretConfirmation;
    canUpdate: boolean;
}) {
    const confirmIdentity = useConfirmIdentity();
    const form = useForm({
        secret_confirmation_minutes: minutes?.toString() ?? '',
    });

    const save = async () => {
        if (await confirmIdentity()) {
            form.submit(UpdateSecretConfirmationController(), {
                preserveScroll: true,
            });
        }
    };

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                void save();
            }}
        >
            <SettingsRow
                label="Ask again before revealing secrets"
                htmlFor="secret_confirmation_minutes"
                description="People confirm it's them, then can reveal this team's secrets for this long."
                error={form.errors.secret_confirmation_minutes}
            >
                <div className="flex items-center gap-2">
                    <NativeSelect
                        id="secret_confirmation_minutes"
                        className="min-w-0 flex-1"
                        value={form.data.secret_confirmation_minutes}
                        onChange={(event) =>
                            form.setData(
                                'secret_confirmation_minutes',
                                event.target.value,
                            )
                        }
                        disabled={!canUpdate}
                    >
                        <option value="">
                            Server default ({server_duration})
                        </option>
                        {options.map((option) => (
                            <option key={option} value={option}>
                                {option === 60
                                    ? 'After 1 hour'
                                    : `After ${option} minutes`}
                            </option>
                        ))}
                    </NativeSelect>
                    {canUpdate && (
                        <SubmitButton icon={Check} processing={form.processing}>
                            Save
                        </SubmitButton>
                    )}
                </div>
            </SettingsRow>
        </form>
    );
}
