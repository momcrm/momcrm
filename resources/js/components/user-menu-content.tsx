import { Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeftRight,
    Keyboard,
    LogOut,
    Monitor,
    Moon,
    Settings,
    Sun,
    UserRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useOpenKeyboardShortcuts } from '@/components/command-palette';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuShortcut,
} from '@/components/ui/dropdown-menu';
import { UserInfo } from '@/components/user-info';
import { useAppearance } from '@/hooks/use-appearance';
import type { Appearance } from '@/hooks/use-appearance';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { cn } from '@/lib/utils';
import { logout } from '@/routes';
import { show as showMember } from '@/routes/members';
import { choose } from '@/routes/portal';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};

const themes: { value: Appearance; label: string; icon: LucideIcon }[] = [
    { value: 'light', label: 'Light', icon: Sun },
    { value: 'dark', label: 'Dark', icon: Moon },
    { value: 'system', label: 'System', icon: Monitor },
];

/**
 * Light, dark or system, switched in place: picking one keeps the menu open
 * so the change can be seen.
 */
function ThemeSwitch() {
    const { appearance, updateAppearance } = useAppearance();

    return (
        <div className="px-2 pt-1 pb-1.5">
            <div className="mb-1.5 text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                Theme
            </div>
            <div
                role="group"
                aria-label="Theme"
                className="grid grid-cols-3 gap-0.5 rounded-md bg-muted p-0.5"
            >
                {themes.map(({ value, label, icon: Icon }) => (
                    <DropdownMenuItem
                        key={value}
                        aria-pressed={appearance === value}
                        onSelect={(event) => {
                            event.preventDefault();
                            updateAppearance(value);
                        }}
                        className={cn(
                            'min-h-0 justify-center gap-1.5 rounded-sm px-1.5 py-1 text-xs',
                            appearance === value
                                ? 'bg-background font-medium shadow-xs focus:bg-background'
                                : 'text-muted-foreground',
                        )}
                    >
                        <Icon className="size-3.5" />
                        {label}
                    </DropdownMenuItem>
                ))}
            </div>
        </div>
    );
}

export function UserMenuContent({ user }: Props) {
    const cleanup = useMobileNavigation();
    const { canOpenPortal } = usePage().props;
    const openKeyboardShortcuts = useOpenKeyboardShortcuts();

    const handleLogout = () => {
        cleanup();
        router.flushAll();
    };

    return (
        <>
            <DropdownMenuLabel className="p-0 font-normal">
                <div className="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                    <UserInfo user={user} showEmail={true} />
                </div>
            </DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuGroup>
                <DropdownMenuItem asChild>
                    <Link
                        className="block w-full cursor-pointer"
                        href={showMember(user.id)}
                        onClick={cleanup}
                    >
                        <UserRound className="mr-2" />
                        View profile
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem asChild>
                    <Link
                        className="block w-full cursor-pointer"
                        href={edit()}
                        prefetch
                        onClick={cleanup}
                    >
                        <Settings className="mr-2" />
                        Account settings
                    </Link>
                </DropdownMenuItem>
                {canOpenPortal && (
                    <DropdownMenuItem asChild>
                        <Link
                            className="block w-full cursor-pointer"
                            href={choose()}
                            onClick={cleanup}
                        >
                            <ArrowLeftRight className="mr-2" />
                            Customer portal
                        </Link>
                    </DropdownMenuItem>
                )}
            </DropdownMenuGroup>
            <DropdownMenuSeparator />
            <ThemeSwitch />
            <DropdownMenuSeparator />
            {openKeyboardShortcuts && (
                <DropdownMenuItem
                    className="cursor-pointer"
                    onSelect={openKeyboardShortcuts}
                >
                    <Keyboard className="mr-2" />
                    Keyboard shortcuts
                    <DropdownMenuShortcut>?</DropdownMenuShortcut>
                </DropdownMenuItem>
            )}
            <DropdownMenuItem asChild>
                <Link
                    className="block w-full cursor-pointer"
                    href={logout()}
                    as="button"
                    onClick={handleLogout}
                    data-test="logout-button"
                >
                    <LogOut className="mr-2" />
                    Sign out
                </Link>
            </DropdownMenuItem>
        </>
    );
}
