<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'System Admin', 'email' => 'admin@mizoebooks.test', 'role' => 'admin', 'password' => 'Admin@123', 'is_active' => true],
            ['name' => 'Lalruatkimi', 'email' => 'seller@mizoebooks.test', 'role' => 'seller', 'password' => 'Seller@123', 'is_active' => true],
            ['name' => 'C. Lalthlamuana', 'email' => 'thlamuana@mizoebooks.test', 'role' => 'seller', 'password' => 'Seller@123', 'is_active' => true],
            ['name' => 'Lalhmingliana', 'email' => 'buyer@mizoebooks.test', 'role' => 'buyer', 'password' => 'Buyer@123', 'is_active' => true],
            ['name' => 'Vanlalruati', 'email' => 'ruati@mizoebooks.test', 'role' => 'buyer', 'password' => 'Buyer@123', 'is_active' => true],
            ['name' => 'R. Zothanmawia', 'email' => 'zothanmawia@mizoebooks.test', 'role' => 'buyer', 'password' => 'Buyer@123', 'is_active' => true],
            ['name' => 'Demo Suspended User', 'email' => 'suspended@mizoebooks.test', 'role' => 'buyer', 'password' => 'Buyer@123', 'is_active' => false],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'role' => $account['role'], 'password' => Hash::make($account['password']), 'is_active' => $account['is_active']]
            );
        }

        $seller = User::where('email', 'seller@mizoebooks.test')->firstOrFail();
        $secondSeller = User::where('email', 'thlamuana@mizoebooks.test')->firstOrFail();
        $buyers = User::whereIn('email', ['buyer@mizoebooks.test', 'ruati@mizoebooks.test', 'zothanmawia@mizoebooks.test'])->get()->keyBy('email');
        $categories = Category::pluck('id', 'name');

        $books = [
            ['seller' => $seller, 'title' => 'Mizo Hnam Thu', 'author' => 'Lalruatkimi', 'category' => 'Mizo Culture', 'description' => 'Mizo hnam, tawng leh culture chungchang a zirna PDF book.', 'price' => 149, 'status' => 'approved'],
            ['seller' => $seller, 'title' => 'Zoram Thawnthu', 'author' => 'Lalruatkimi', 'category' => 'History', 'description' => 'Zoram history leh thawnthu inzawmna.', 'price' => 199, 'status' => 'approved'],
            ['seller' => $seller, 'title' => 'Tlawmngaihna', 'author' => 'Lalruatkimi', 'category' => 'Novel', 'description' => 'Mizo nunphung atanga novel tawite.', 'price' => 99, 'status' => 'pending'],
            ['seller' => $seller, 'title' => 'Mizo Tawng Zirna', 'author' => 'Lalruatkimi', 'category' => 'Academic', 'description' => 'Mizo tawng zir tur guide.', 'price' => 129, 'status' => 'approved'],
            ['seller' => $seller, 'title' => 'Zoram Hla Thlan', 'author' => 'Lalruatkimi', 'category' => 'Poetry', 'description' => 'Zoram hla thlan khawm.', 'price' => 119, 'status' => 'approved'],
            ['seller' => $seller, 'title' => 'Vanglai Chanchin', 'author' => 'Lalruatkimi', 'category' => 'Novel', 'description' => 'Zoram chanchinbu tawite.', 'price' => 89, 'status' => 'approved'],
            ['seller' => $seller, 'title' => 'Khua leh Tui', 'author' => 'Lalruatkimi', 'category' => 'Novel', 'description' => 'Mizo novel thar, editor review nghah mek.', 'price' => 139, 'status' => 'pending'],
            ['seller' => $seller, 'title' => 'Mizo Proverbs', 'author' => 'Lalruatkimi', 'category' => 'Mizo Culture', 'description' => 'Mizo thu hlui leh awmze thui tak.', 'price' => 99, 'status' => 'rejected'],
            ['seller' => $secondSeller, 'title' => 'Ramri Tlang', 'author' => 'C. Lalthlamuana', 'category' => 'Novel', 'description' => 'Tlangram nun chungchang novel.', 'price' => 149, 'status' => 'approved'],
            ['seller' => $secondSeller, 'title' => 'Mizo Folk Tales', 'author' => 'C. Lalthlamuana', 'category' => 'Children', 'description' => 'Mizo folk tale thlan khawm, naupangte tan.', 'price' => 159, 'status' => 'approved'],
            ['seller' => $secondSeller, 'title' => 'Hrilhfiahtute', 'author' => 'C. Lalthlamuana', 'category' => 'Biography', 'description' => 'Mizo mi pawimawh biography.', 'price' => 179, 'status' => 'approved'],
            ['seller' => $secondSeller, 'title' => 'Hringnun Kawng', 'author' => 'C. Lalthlamuana', 'category' => 'Self Development', 'description' => 'Nun dan leh self-development guide.', 'price' => 199, 'status' => 'approved'],
            ['seller' => $secondSeller, 'title' => 'Mizo Cookbook', 'author' => 'C. Lalthlamuana', 'category' => 'Mizo Culture', 'description' => 'Mizo ei leh in recipe book, physical copy delivery nen.', 'price' => 299, 'format' => 'physical', 'stock' => 18, 'shipping_fee' => 60, 'status' => 'approved'],
            ['seller' => $seller, 'title' => 'Zoram Photo Album', 'author' => 'Lalruatkimi', 'category' => 'History', 'description' => 'Zoram hmun pawimawh photo leh chanchin, physical collector edition. He album-ah hian ramngaw, tlang, lui leh khawpui thar lo la zauh zel te photo hmangin kan hnam nun leh ram mawi dan a tarlang. Photo tin hian a hmun hming, a chanchin tawi leh a pawimawhna chu tawi tein hrilhfiah a ni.\n\nMizoram chhunga hmun hriat lar leh hmun hriat loh zawk te chu hun hrang hrang atanga lak a ni a, chuvangin khawvel danglam zel nen kan ram awmzia pawh a hmuhtir. Chhiartu tan hmun thar hriat belh nan, naupangte tan an ram chanchin zir nan, leh chhungkawte tana dah that tlak thil hlu atan pawh a tha.\n\nCollector edition hi paper tha leh cover him hmangin siam a ni. Photo hmuh mai bakah, a hmunte nen inzawmna, hnam nun leh thlahte hnena kan ram luah thu pawimawhzia pawh a hrilh. Zoram hmun pawimawh photo leh chanchin zawng zawng hi phiah tinah chhiar theih turin buatsaih a ni.', 'price' => 399, 'format' => 'physical', 'stock' => 6, 'shipping_fee' => 80, 'status' => 'approved'],
        ];

        foreach ($books as $data) {
            Book::updateOrCreate(
                ['seller_id' => $data['seller']->id, 'title' => $data['title']],
                ['author' => $data['author'], 'category_id' => $categories[$data['category']], 'description' => $data['description'], 'price' => $data['price'], 'format' => $data['format'] ?? 'pdf', 'stock' => $data['stock'] ?? null, 'shipping_fee' => $data['shipping_fee'] ?? 0, 'pdf_path' => ($data['format'] ?? 'pdf') === 'pdf' ? 'ebooks/sample.pdf' : null, 'status' => $data['status']]
            );
        }

        $purchases = [
            ['buyer' => 'buyer@mizoebooks.test', 'title' => 'Mizo Hnam Thu', 'status' => 'paid'],
            ['buyer' => 'buyer@mizoebooks.test', 'title' => 'Mizo Tawng Zirna', 'status' => 'paid'],
            ['buyer' => 'buyer@mizoebooks.test', 'title' => 'Mizo Folk Tales', 'status' => 'refunded'],
            ['buyer' => 'ruati@mizoebooks.test', 'title' => 'Zoram Thawnthu', 'status' => 'paid'],
            ['buyer' => 'ruati@mizoebooks.test', 'title' => 'Ramri Tlang', 'status' => 'paid'],
            ['buyer' => 'zothanmawia@mizoebooks.test', 'title' => 'Hrilhfiahtute', 'status' => 'paid'],
            ['buyer' => 'zothanmawia@mizoebooks.test', 'title' => 'Hringnun Kawng', 'status' => 'paid'],
        ];

        foreach ($purchases as $purchase) {
            $book = Book::where('title', $purchase['title'])->firstOrFail();
            Purchase::updateOrCreate(
                ['user_id' => $buyers[$purchase['buyer']]->id, 'book_id' => $book->id],
                ['amount' => $book->price, 'status' => $purchase['status']]
            );
        }
    }
}
