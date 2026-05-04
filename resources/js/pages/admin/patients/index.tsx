import { Head, Link, router, useForm } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { AdminPagination } from '@/components/admin/admin-pagination';
import { AdminStatCard } from '@/components/admin/admin-stat-card';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Paginated } from '@/types';
import { index as patientsIndex, show as patientsShow } from '@/routes/admin/patients';

type PatientRow = {
    id: number;
    full_name: string | null;
    email: string | null;
    phone: string | null;
    city: string | null;
    gender: string | null;
    date_of_birth: string | null;
    bookings_count: number;
    medical_records_count: number;
};

type Props = {
    patients: Paginated<PatientRow>;
    filters: { search: string; city: string; gender: string };
    cities: string[];
    stats: Record<string, number>;
};

export default function PatientsIndex({ patients, filters, cities, stats }: Props) {
    const form = useForm({
        search: filters.search ?? '',
        city: filters.city ?? 'all',
        gender: filters.gender ?? 'all',
    });

    function submit() {
        router.get(
            patientsIndex().url,
            {
                search: form.data.search || undefined,
                city: form.data.city === 'all' ? undefined : form.data.city,
                gender: form.data.gender === 'all' ? undefined : form.data.gender,
            },
            { preserveState: true, preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Patients" />

            <div className="space-y-8">
                <div className="space-y-2">
                    <p className="text-sm uppercase tracking-[0.22em] text-muted-foreground">Admin / Patients</p>
                    <h1 className="text-3xl font-semibold tracking-tight">Patients</h1>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard label="Total patients" value={stats.total} />
                    <AdminStatCard label="With records" value={stats.with_records} />
                    <AdminStatCard label="Active bookings" value={stats.active_bookings} />
                    <AdminStatCard label="Completed visits" value={stats.completed_visits} />
                </div>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="px-5"><CardTitle>Filters</CardTitle></CardHeader>
                    <CardContent className="grid gap-3 px-5 md:grid-cols-2 xl:grid-cols-4">
                        <div className="relative xl:col-span-2">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input value={form.data.search} onChange={(event) => form.setData('search', event.target.value)} placeholder="Search patient name, email, phone..." className="pl-9" />
                        </div>
                        <select value={form.data.city} onChange={(event) => form.setData('city', event.target.value)} className="border-input rounded-md border bg-transparent px-3 py-2.5 text-sm shadow-xs">
                            <option value="all">All cities</option>
                            {cities.map((city) => <option key={city} value={city}>{city}</option>)}
                        </select>
                        <select value={form.data.gender} onChange={(event) => form.setData('gender', event.target.value)} className="border-input rounded-md border bg-transparent px-3 py-2.5 text-sm shadow-xs">
                            <option value="all">All genders</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                        <div className="flex gap-2 xl:col-span-4">
                            <Button onClick={submit}>Apply filters</Button>
                            <Button variant="outline" onClick={() => router.get(patientsIndex().url, {}, { preserveScroll: true, preserveState: true })}>Reset</Button>
                        </div>
                    </CardContent>
                </Card>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="px-5"><CardTitle>Patients table</CardTitle></CardHeader>
                    <CardContent className="space-y-5 px-5">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Patient</TableHead>
                                    <TableHead>City</TableHead>
                                    <TableHead>Gender</TableHead>
                                    <TableHead>Date of birth</TableHead>
                                    <TableHead>Bookings</TableHead>
                                    <TableHead>Records</TableHead>
                                    <TableHead className="text-right">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {patients.data.map((patient) => (
                                    <TableRow key={patient.id}>
                                        <TableCell>
                                            <div className="font-medium">{patient.full_name}</div>
                                            <div className="text-xs text-muted-foreground">{patient.email}</div>
                                        </TableCell>
                                        <TableCell>{patient.city ?? '-'}</TableCell>
                                        <TableCell className="capitalize">{patient.gender ?? '-'}</TableCell>
                                        <TableCell>{patient.date_of_birth ?? '-'}</TableCell>
                                        <TableCell>{patient.bookings_count}</TableCell>
                                        <TableCell>{patient.medical_records_count}</TableCell>
                                        <TableCell className="text-right">
                                            <Button variant="outline" size="sm" asChild><Link href={patientsShow(patient.id)}>View</Link></Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                        <AdminPagination links={patients.links} />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
