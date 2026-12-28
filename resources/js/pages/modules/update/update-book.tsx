import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import AppLayout from "@/layouts/app-layout";
import { BreadcrumbItem } from "@/types";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Button } from "@/components/ui/button";
import { ArrowLeft, FilePenLine, Loader2, Plus, RefreshCcw, Upload, X } from "lucide-react";
import { useForm, router, Head } from "@inertiajs/react";
import { toast } from "sonner";
import { useState } from "react";

type Category = {
    id: number;
    name: string;
};

type BookFormData = {
    id: string;
    title: string;
    author: string;
    category_id: string;
    image: File | null;
    remove_image: boolean;
    description: string;
    status: string;
    total_quantity: string;
};

type CreateBookProps = {
    book: {
        id: string;
        title: string;
        author: string;
        category_id: string;
        image?: string | null;
        description: string;
        status: string;
        total_quantity: number;
        reserved_quantity: number;
        borrowed_quantity: number;
    };
    categories: Category[];
}

const CreateBook = ({ book, categories }: CreateBookProps) => {
    const { data, setData, reset, clearErrors } = useForm<BookFormData>({
        id: book.id,
        title: book.title,
        author: book.author,
        category_id: book.category_id || "",
        image: null,
        remove_image: false,
        description: book.description || "",
        status: book.status,
        total_quantity: String(book.total_quantity),
    });

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: "Book",
            href: route("books.index"),
        },
        {
            title: "Edit Book",
            href: route("books.edit", { id: data.id }),
        },
    ];

    const [processing, setProcessing] = useState(false);
    const [imagePreview, setImagePreview] = useState<string | null>(book.image || null);

    const handleImageChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (file) {
            setData((previous) => ({ ...previous, image: file, remove_image: false }));
            const reader = new FileReader();
            reader.onloadend = () => {
                setImagePreview(reader.result as string);
            };
            reader.readAsDataURL(file);
        }
    };

    const removeImage = () => {
        setData((previous) => ({ ...previous, image: null, remove_image: true }));
        setImagePreview(null);
    };

    const handleSubmit = (e: React.FormEvent<HTMLFormElement>) => {
        setProcessing(true);
        e.preventDefault();
        router.post(route("books.update", { id: data.id }), { ...data, _method: 'put' }, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Book updated successfully");
                setProcessing(false);
                reset();
            },
            onError: (e) => {
                for (const [field, message] of Object.entries(e)) {
                    toast.error("Oops, please try again", {
                        description: `${message}`,
                    });
                }
                setProcessing(false);
            },
        });
    };

    const handleReset = () => {
        reset();
        clearErrors();
        setImagePreview(book.image || null);
        toast.info("Form inputs reset.");
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Book Reservation" />
            <div className="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
                <div className="flex justify-between items-center mb-4">
                    <Button variant="outline" onClick={() => router.visit(route("books.index"))}>
                        <ArrowLeft className="w-4 h-4 mr-2" />
                        Back to Books
                    </Button>
                </div>

                <div className="relative h-full flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border p-5">
                    <div className="flex flex-col gap-1">
                        <h2 className="text-lg font-semibold">Create Book</h2>
                        <p className="text-sm text-muted-foreground">Create a new book in the library</p>
                    </div>
                    <form onSubmit={handleSubmit} className="mt-4">
                        <div className="grid w-full items-center gap-4 mt-4">
                            <div className="flex flex-col space-y-1.5">
                                <Label htmlFor="title">Title</Label>
                                <Input
                                    id="title"
                                    type="text"
                                    value={data.title}
                                    onChange={(e) => setData("title", e.target.value)}
                                    placeholder="Title"
                                />
                            </div>
                        </div>

                        <div className="grid w-full items-center gap-4 mt-4">
                            <div className="flex flex-col space-y-1.5">
                                <Label htmlFor="author">Author</Label>
                                <Input
                                    id="author"
                                    type="text"
                                    value={data.author}
                                    onChange={(e) => setData("author", e.target.value)}
                                    placeholder="Author"
                                />
                            </div>
                        </div>

                        <div className="grid w-full items-center gap-4 mt-4">
                            <div className="flex flex-col space-y-1.5">
                                <Label htmlFor="category">Category</Label>
                                <Select value={data.category_id} onValueChange={(value) => setData("category_id", value)}>
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Select category (optional)" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {categories.map((category) => (
                                            <SelectItem key={category.id} value={category.id.toString()}>
                                                {category.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid w-full items-center gap-4 mt-4">
                            <div className="flex flex-col space-y-1.5">
                                <Label htmlFor="description">Description</Label>
                                <Textarea
                                    id="description"
                                    value={data.description}
                                    onChange={(e) => setData("description", e.target.value)}
                                    placeholder="Book description (optional)"
                                    rows={4}
                                />
                            </div>
                        </div>

                        <div className="grid w-full items-center gap-4 mt-4">
                            <div className="flex flex-col space-y-1.5">
                                <Label htmlFor="total_quantity">Total quantity</Label>
                                <Input
                                    id="total_quantity"
                                    type="number"
                                    min={book.reserved_quantity + book.borrowed_quantity}
                                    value={data.total_quantity}
                                    onChange={(e) => setData("total_quantity", e.target.value)}
                                    placeholder="Total number of copies"
                                />
                                <p className="text-xs text-muted-foreground">
                                    Includes {book.reserved_quantity} reserved and {book.borrowed_quantity} borrowed copies.
                                </p>
                            </div>
                        </div>

                        <div className="grid w-full items-center gap-4 mt-4">
                            <div className="flex flex-col space-y-1.5">
                                <Label htmlFor="image">Book Image</Label>
                                {imagePreview ? (
                                    <div className="relative w-full max-w-sm">
                                        <img
                                            src={imagePreview}
                                            alt="Preview"
                                            className="w-full h-48 object-cover rounded-lg border"
                                        />
                                        <Button
                                            type="button"
                                            variant="destructive"
                                            size="icon"
                                            className="absolute top-2 right-2"
                                            onClick={removeImage}
                                        >
                                            <X className="w-4 h-4" />
                                        </Button>
                                    </div>
                                ) : (
                                    <div className="flex items-center gap-4">
                                        <Input
                                            id="image"
                                            type="file"
                                            accept="image/*"
                                            onChange={handleImageChange}
                                            className="hidden"
                                        />
                                        <Label
                                            htmlFor="image"
                                            className="flex items-center gap-2 px-4 py-2 border rounded-md cursor-pointer hover:bg-accent"
                                        >
                                            <Upload className="w-4 h-4" />
                                            Upload Image
                                        </Label>
                                        <span className="text-sm text-muted-foreground">
                                            No image selected
                                        </span>
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="grid w-full items-center gap-4 mt-4">
                            <div className="flex flex-col space-y-1.5">
                                <Label htmlFor="status">Status</Label>
                                <Select value={data.status} onValueChange={(value) => setData("status", value)}>
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder={data.status ? undefined : "Select status"} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="Available">Available</SelectItem>
                                        <SelectItem value="Unavailable">Unavailable</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="flex items-center gap-4 mt-4">
                            <Button type="submit" disabled={processing}>
                                {processing && <Loader2 className="w-4 h-4 mr-2 animate-spin" />}
                                {!processing && <FilePenLine className="w-4 h-4 mr-2" />}
                                Update Book
                            </Button>
                            <Button type="button" variant="outline" onClick={handleReset}>
                                <RefreshCcw className="w-4 h-4 mr-2" />
                                Reset
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </AppLayout>
    );
};

export default CreateBook;
