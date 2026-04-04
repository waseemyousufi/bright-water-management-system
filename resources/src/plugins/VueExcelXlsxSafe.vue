<template>
    <button @click="exportExcel">
        <slot></slot>
    </button>
</template>

<script>
function pickXlsx(moduleValue) {
    const queue = [moduleValue];
    const seen = new Set();

    while (queue.length > 0) {
        const current = queue.shift();
        if (!current) {
            continue;
        }

        if (typeof current === "object" || typeof current === "function") {
            if (seen.has(current)) {
                continue;
            }
            seen.add(current);

            if (current.utils && typeof current.utils.book_new === "function") {
                return current;
            }

            if (current.default) {
                queue.push(current.default);
            }
            if (current["module.exports"]) {
                queue.push(current["module.exports"]);
            }
        }
    }

    return null;
}

async function resolveXlsx() {
    const importCandidates = [
        () => import("xlsx"),
        () => import("xlsx/dist/xlsx.full.min.js"),
        () => import("xlsx/dist/xlsx.min.js"),
    ];

    for (let i = 0; i < importCandidates.length; i += 1) {
        try {
            const loaded = await importCandidates[i]();
            const resolved = pickXlsx(loaded);
            if (resolved) {
                return resolved;
            }
        } catch (error) {
            // Try next candidate.
        }
    }

    if (typeof window !== "undefined") {
        const fromGlobal = pickXlsx(window.XLSX);
        if (fromGlobal) {
            return fromGlobal;
        }
    }

    return null;
}

export default {
    name: "vue-excel-xlsx",
    props: {
        columns: {
            type: Array,
            default: () => [],
        },
        data: {
            type: Array,
            default: () => [],
        },
        fileName: {
            type: String,
            default: "excel",
        },
        sheetName: {
            type: String,
            default: "SheetName",
        },
        fileType: {
            type: String,
            default: "xlsx",
            validator: (val) => ["xlsx", "xls"].includes(val),
        },
    },

    methods: {
        async exportExcel() {
            const rows = [];
            const headers = [];

            if (this.columns.length === 0) {
                console.log("Add columns!");
                return;
            }

            if (this.data.length === 0) {
                console.log("Add data!");
                return;
            }

            this.columns.forEach((column) => {
                headers.push(column.label);
            });
            rows.push(headers);

            this.data.forEach((value) => {
                const innerRowData = [];
                this.columns.forEach((column) => {
                    let fieldValue = value[column.field];
                    if (column.field.split(".").length > 1) {
                        fieldValue = this.getNestedValue(value, column.field);
                    }

                    if (column.dataFormat && typeof column.dataFormat === "function") {
                        innerRowData.push(column.dataFormat(fieldValue));
                    } else {
                        innerRowData.push(fieldValue);
                    }
                });
                rows.push(innerRowData);
            });

            const XLSX = await resolveXlsx();
            const writeFile = XLSX && (XLSX.writeFile || XLSX.writeFileSync);
            if (!XLSX || !XLSX.utils || typeof XLSX.utils.book_new !== "function" || typeof writeFile !== "function") {
                this.downloadAsCsv(rows);
                return;
            }

            const fileName = `${this.fileName}.${this.fileType}`;
            const workbook = XLSX.utils.book_new();
            const worksheet = XLSX.utils.aoa_to_sheet(rows);
            XLSX.utils.book_append_sheet(workbook, worksheet, this.sheetName);
            writeFile.call(XLSX, workbook, fileName);
        },

        downloadAsCsv(rows) {
            const csvContent = rows
                .map((row) =>
                    row
                        .map((cell) => {
                            if (cell === null || cell === undefined) {
                                return "";
                            }
                            const text = String(cell).replace(/"/g, '""');
                            return `"${text}"`;
                        })
                        .join(",")
                )
                .join("\n");

            const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
            const fileName = `${this.fileName}.csv`;
            const link = document.createElement("a");
            const url = URL.createObjectURL(blob);
            link.href = url;
            link.setAttribute("download", fileName);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        },

        getNestedValue(object, path) {
            let normalizedPath = path.replace(/\[(\w+)\]/g, ".$1");
            normalizedPath = normalizedPath.replace(/^\./, "");

            const keys = normalizedPath.split(".");
            let current = object;

            for (let i = 0; i < keys.length; ++i) {
                const key = keys[i];
                if (key in current) {
                    current = current[key];
                } else {
                    return;
                }
            }

            return current;
        },
    },
};
</script>
