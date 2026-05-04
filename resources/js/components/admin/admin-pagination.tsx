import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { PaginationLink } from '@/types';

export function AdminPagination({ links }: { links: PaginationLink[] }) {
    const pageLinks = links.filter(
        (link) =>
            link.label.includes('Previous') ||
            link.label.includes('Next') ||
            !Number.isNaN(Number(link.label.replace(/&laquo;|&raquo;/g, '').trim())),
    );

    if (pageLinks.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center gap-2">
            {pageLinks.map((link) => (
                <Button
                    key={`${link.label}-${link.url}`}
                    variant={link.active ? 'default' : 'outline'}
                    size="sm"
                    asChild={link.url !== null}
                    disabled={link.url === null}
                >
                    {link.url ? (
                        <Link href={link.url} preserveScroll preserveState>
                            <span
                                dangerouslySetInnerHTML={{
                                    __html: link.label,
                                }}
                            />
                        </Link>
                    ) : (
                        <span
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    )}
                </Button>
            ))}
        </div>
    );
}
