<!-- ✅ Filter Modal Wrapper -->
<div id="filterModal" class="fixed inset-0 bg-black bg-opacity-40 hidden z-50 flex items-center justify-center">

    <!-- Modal Box -->
    <div class="bg-white w-full max-w-3xl rounded-xl shadow-lg">

        <div class="p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-semibold text-gray-900">Products</h2>

                <!-- ✅ Close Button -->
                <button onclick="document.getElementById('filterModal').classList.add('hidden')"
                    class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <div class="grid grid-cols-2 gap-6">

                <!-- Name -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">NAME</label>
                    <input type="text" name="name"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                </div>

                <!-- SKU -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">SKU</label>
                    <input type="text" name="sku"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">CATEGORY</label>
                    <div class="relative">
                        <select name="category"
                            class="w-full appearance-none px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                            <option value="">--</option>
                            <option value="lights">Lights & Electrical</option>
                            <option value="tools">Tools & Hardware</option>
                        </select>
                        <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    </div>
                </div>

                <!-- Brand -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">BRAND</label>
                    <select name="brand"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        <option value="">--</option>
                    </select>
                </div>

                <!-- Buying Price -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">BUYING PRICE</label>
                    <input type="text" name="buying_price"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                </div>

                <!-- Barcode -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">BARCODE</label>
                    <select name="barcode"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        <option value="">--</option>
                    </select>
                </div>

                <!-- Selling Price -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">SELLING PRICE</label>
                    <input type="text" name="selling_price"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                </div>

                <!-- Tax -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">TAX</label>
                    <select name="tax"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        <option value="">--</option>
                    </select>
                </div>

                <!-- Unit -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">UNIT</label>
                    <select name="unit"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        <option value="">--</option>
                    </select>
                </div>

                <!-- Purchasable -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">PURCHASABLE</label>
                    <select name="purchasable"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        <option value="">--</option>
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">STATUS</label>
                    <select name="status"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        <option value="">--</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <!-- Show Stock Out -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">SHOW STOCK OUT</label>
                    <select name="show_stock_out"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        <option value="">--</option>
                    </select>
                </div>

                <!-- File Attachment -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">FILE ATTACHMENT</label>
                    <select name="file_attachment"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        <option value="">--</option>
                    </select>
                </div>

                <!-- Refundable -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">REFUNDABLE</label>
                    <select name="refundable"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        <option value="">--</option>
                    </select>
                </div>

            </div>

            <!-- ✅ Buttons -->
            <div class="flex items-center justify-start space-x-3 mt-6">
                <button type="submit"
                    class="flex items-center gap-2 bg-[#10B981] text-white rounded-lg px-5 py-2.5 text-sm font-medium hover:bg-[#059669]">
                    <i class="fas fa-search"></i>
                    <span>Search</span>
                </button>

                <button type="reset"
                    class="flex items-center gap-2 bg-gray-800 text-white rounded-lg px-5 py-2.5 text-sm font-medium hover:bg-gray-700">
                    <i class="fas fa-times"></i>
                    <span>Clear</span>
                </button>
            </div>

        </div>

    </div>
</div>
