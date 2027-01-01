import { Head, router } from '@inertiajs/react';
import ConfirmIdentity from '@/components/auth/confirm-identity';
import type { ConfirmationMethods } from '@/components/auth/confirm-identity';

export default function ConfirmPassword({
    methods,
    email,
    continueTo,
}: {
    methods: ConfirmationMethods;
    email: string;
    /** The page they were sent here from. */
    continueTo: string;
}) {
    return (
        <>
            <Head title="Confirm it's you" />
            <ConfirmIdentity
                methods={methods}
                email={email}
                onConfirmed={() => router.visit(continueTo)}
            />
        </>
    );
}

ConfirmPassword.layout = {
    title: "Confirm it's you",
    description: 'This part of MomCRM needs a quick check before you continue.',
};
