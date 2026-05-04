import { Badge } from '@/components/ui/badge';

const variants = {
    approved: 'default',
    confirmed: 'default',
    completed: 'default',
    pending: 'secondary',
    rejected: 'destructive',
    cancelled: 'destructive',
    doctor: 'outline',
    center: 'outline',
} as const;

export function AdminStatusBadge({ value }: { value: string }) {
    const variant = variants[value as keyof typeof variants] ?? 'outline';

    return (
        <Badge variant={variant} className="capitalize">
            {value.replace('_', ' ')}
        </Badge>
    );
}
