import { Form, Head } from '@inertiajs/react';
import CenterController from '@/actions/App/Http/Controllers/Admin/CenterController';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = {
    center: {
        id: number;
        name: string;
        manager_name: string | null;
        email: string | null;
        phone: string | null;
        type: string;
        license_number: string | null;
        phone_public: string | null;
        description: string | null;
        address: string | null;
        city: string | null;
        emergency_24_7: boolean;
        is_active: boolean;
    };
    types: string[];
};

const textareaClassName =
    'border-input placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 flex min-h-28 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px]';

export default function CenterEdit({ center, types }: Props) {
    return (
        <>
            <Head title={`Edit ${center.name}`} />

            <Card className="rounded-3xl py-5">
                <CardHeader className="px-5"><CardTitle>Edit center</CardTitle></CardHeader>
                <CardContent className="px-5">
                    <Form {...CenterController.update.form(center.id)} className="grid gap-5 md:grid-cols-2">
                        {({ errors, processing }) => (
                            <>
                                <Field label="Center name" name="name" defaultValue={center.name} error={errors.name} />
                                <Field label="Manager name" name="manager_name" defaultValue={center.manager_name ?? ''} error={errors.manager_name} />
                                <Field label="Email" name="email" type="email" defaultValue={center.email ?? ''} error={errors.email} />
                                <Field label="Phone" name="phone" defaultValue={center.phone ?? ''} error={errors.phone} />
                                <div className="grid gap-2">
                                    <Label htmlFor="type">Type</Label>
                                    <select id="type" name="type" defaultValue={center.type} className="border-input rounded-md border bg-transparent px-3 py-2.5 text-sm shadow-xs">
                                        {types.map((type) => <option key={type} value={type}>{type}</option>)}
                                    </select>
                                    {errors.type ? <p className="text-sm text-destructive">{errors.type}</p> : null}
                                </div>
                                <Field label="License number" name="license_number" defaultValue={center.license_number ?? ''} error={errors.license_number} />
                                <Field label="Public phone" name="phone_public" defaultValue={center.phone_public ?? ''} error={errors.phone_public} />
                                <Field label="City" name="city" defaultValue={center.city ?? ''} error={errors.city} />

                                <div className="grid gap-2 md:col-span-2">
                                    <Label htmlFor="description">Description</Label>
                                    <textarea id="description" name="description" defaultValue={center.description ?? ''} className={textareaClassName} />
                                    {errors.description ? <p className="text-sm text-destructive">{errors.description}</p> : null}
                                </div>

                                <div className="grid gap-2 md:col-span-2">
                                    <Label htmlFor="address">Address</Label>
                                    <textarea id="address" name="address" defaultValue={center.address ?? ''} className={textareaClassName} />
                                    {errors.address ? <p className="text-sm text-destructive">{errors.address}</p> : null}
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="emergency_24_7">Emergency support</Label>
                                    <select id="emergency_24_7" name="emergency_24_7" defaultValue={center.emergency_24_7 ? '1' : '0'} className="border-input rounded-md border bg-transparent px-3 py-2.5 text-sm shadow-xs">
                                        <option value="1">24/7 available</option>
                                        <option value="0">Standard hours</option>
                                    </select>
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="is_active">Center state</Label>
                                    <select id="is_active" name="is_active" defaultValue={center.is_active ? '1' : '0'} className="border-input rounded-md border bg-transparent px-3 py-2.5 text-sm shadow-xs">
                                        <option value="1">Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                </div>

                                <div className="md:col-span-2 flex gap-3">
                                    <Button type="submit" disabled={processing}>Save changes</Button>
                                </div>
                            </>
                        )}
                    </Form>
                </CardContent>
            </Card>
        </>
    );
}

function Field({ label, name, defaultValue, error, type = 'text' }: { label: string; name: string; defaultValue: string; error?: string; type?: string }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <Input id={name} name={name} type={type} defaultValue={defaultValue} />
            {error ? <p className="text-sm text-destructive">{error}</p> : null}
        </div>
    );
}
