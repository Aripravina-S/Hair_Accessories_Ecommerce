-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3308
-- Generation Time: Sep 07, 2025 at 08:18 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hair`
--

-- --------------------------------------------------------

--
-- Table structure for table `add_product`
--

CREATE TABLE `add_product` (
  `category` varchar(255) NOT NULL,
  `product_id` varchar(255) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `brand` varchar(255) NOT NULL,
  `price_mrp` decimal(10,2) NOT NULL,
  `year` int(11) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `image_hover` varchar(255) DEFAULT NULL,
  `description` varchar(500) NOT NULL,
  `material` varchar(255) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `product_type` varchar(255) NOT NULL,
  `date_added` timestamp NOT NULL DEFAULT current_timestamp(),
  `after_discount` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `add_product`
--

INSERT INTO `add_product` (`category`, `product_id`, `product_name`, `brand`, `price_mrp`, `year`, `image`, `image_hover`, `description`, `material`, `color`, `product_type`, `date_added`, `after_discount`) VALUES
('designer headbands', '111', 'Floral Shape Kundan Studded Hair Band', 'hanna pvt ltd', 1999.00, 2024, 'uploads/head1.jpg', 'uploads/head2.jpg', 'Want to flaunt your charm in Parineeti style? Come closer, we have a surprise for you. Want to know what? Whispering don’t tell anyone, check our Parineeti Chopra-inspired Floral Kundan Studded Hairband straight from the Ishhaara\'s closet. Wear this piece and glam up your look lavishly. \r\n\r\nEager to learn more? Jump right into the standout features of this bold statement piece and make a timeless addition to your ethnic wardrobe.', 'metal', 'white', 'Headbands', '2025-04-06 07:38:26', NULL),
('Daily Use', '1234', 'Bow Clip', 'manita', 350.00, 2025, 'uploads/bow1.jpg', 'uploads/bow2.jpg', 'A classic bow clip for women\'s and girl\'s', 'Fabric', 'white', 'Hair bows', '2025-04-12 17:36:04', NULL),
('Daily Use', '212', 'cloth elastic band', 'hanitala', 50.00, 2024, 'uploads/elastic1.png', 'uploads/elastic2.png', 'A good quality elastic for girls and women\'s for daily usage soft material  ', 'Fabric', 'Multicolor', 'Elastic hair ties', '2025-04-07 02:43:48', NULL),
('Daily Use', '234', 'claw clip', 'himami', 250.00, 2025, 'uploads/du7.webp', 'uploads/du6.webp', 'Add a splash of playful charm to your style with this Fun Cartoon Shark Design! Featuring a cheerful shark with an animated expression, this design is perfect for kids, teens, and the young at heart. Whether it’s on a t-shirt, accessory, or decor, the vibrant colors and adorable details make it a standout piece that brings smiles wherever it goes.', 'Plastic', 'Brown', 'Character clips', '2025-04-06 07:17:29', NULL),
('Wedding Accessories', '235', 'Gold Tone Ad Flower Bridal Hair Clip', 'mia', 800.00, 2025, 'uploads/img-9280-1000x1000.webp', 'uploads/img-9277-1000x1000.webp', 'Elevate your bridal look with the stunning Gold Tone AD Flower Bridal Hair Clip. Expertly crafted with a French Barette design, this accessory adds a touch of elegance to any hairstyle. The intricate gold tone flowers with AD detailing provide just the right amount of sparkle for a truly glamorous look.', 'Metal', 'Gold', 'Hair clips', '2025-04-06 07:18:31', NULL),
('designer headbands', '236', 'Gold Freshwater Pearl Hairband', 'MAHEK', 3200.00, 2024, 'uploads/head3.jpg', 'uploads/head4.jpg', 'Featuring a gold hairband studded with freshwater pearls. Perfect for cocktail parties or engagement ceremonies.', 'Pearl', 'Gold', 'Headbands', '2025-04-06 07:54:00', NULL),
('Occasional Use ', '237', 'Elastic Pearl hair band Bands Rubber Band (Multicolor)', 'Kimkhan', 150.00, 2025, 'uploads/rub1.jpg', 'uploads/rub2.jpg', '15 pcs Rubber band Elastic Pearl hair band Bands', 'Fabric', 'Black', 'Elastic hair ties', '2025-04-06 10:09:24', NULL),
('Wedding Accessories', '546', 'Silver Crystal Hair Piece ', 'EASEDAILY', 3434.00, 2024, 'uploads/bride1.jpg', 'uploads/bride2.jpg', 'Vintage hair piece are made of high quality of alloy and durable wire ,it will not fade and easily broke . It is very sturdy and will not be bent into other shapes', 'Metal', 'Sliver', 'Bridal combs', '2025-04-12 19:48:44', NULL),
('Vacation/Beach Vibes', 'PR0035', 'Starfish Hair Clip', 'Aluinn', 1241.00, 2023, 'uploads/beach1.jpg', 'uploads/beach2.jpg', 'STARFISH HAIRPIN MATERIAL：No carve Equipped with alloy clamp Better stationary styling.There are a litte Different sizes Because of natural materials . Approx Size: 2.3 inches.\r\nStarfish Hair Accessory accessories pure handmade and natural environment-friendly material will not fade or turn colors easy; Because of nature ,so the hairpin retains the smell of the sea.', 'Shell', 'White', 'Hair clips', '2025-04-12 20:05:56', NULL),
('Vacation/Beach Vibes ', 'PR0036', 'Statement Starfish Hair Claw Clip', 'TwinkleStudioHK', 1201.00, 2023, 'uploads/beach3.jpg', 'uploads/beach4.jpg', 'Real Sea Shell Hair Barrette Clips, Bohemian Seashell Barrettes, Bridal Hair Clip, Beach Girl Jewelry', 'metal', 'white', 'Hair claws', '2025-04-14 06:36:22', NULL),
('Vacation/Beach Vibes', 'PR0037', 'Shell Hair Pin for Beach', 'NumaiDesigns', 460.00, 2023, 'uploads/beach5.jpg', 'uploads/beach6.jpg', 'Make everyday a good hair day. These hair pins are made with calico scallop shells handpicked from the Atlantic Florida coasts. These pretty hair pins will add a cheerful touch of coastal flare to your hairdo.', 'natural shells', 'Multicolor', 'Hairpins', '2025-04-14 06:38:26', NULL),
('Daily Use', 'PR0038', 'Purple Hair Bows for Women', 'MXXGMYJ', 299.80, 2024, 'uploads/purplebow1.jpg', 'uploads/purplebow2.jpg', 'Versatile Long Tail Bow Hair Clip for Women Girls Kids: The silky hair ribbon barrettes for women girls can also be excellent girls barrettes for women fine hair, large hair clip for women thick hair, perfect match of all kinds of dresses combining a minimalist style, also vintage satin hair bow barrettes for women, big pink hair bow clip for girls, which can easily meet daily needs, ribbon hair clips for women girls, purple hair ribbon clip, light purple ribbon bows for hair', 'Fabric', 'Lilac', 'Hair bows', '2025-04-14 10:59:40', NULL),
('Elegant', 'PR0039', 'Fish Bone Hair Clips Large Metal Hair Claw Clips', 'KuuGuu', 343.00, 2025, 'uploads/fishcli2.jpg', 'uploads/fishclip1.jpg', 'Fish bone hair clips are exquisite gifts for girls and women, you can give them to your family or friends on Thanksgiving Day, Christmas, Mother\'s Day, Valentine\'s Day, Birthday, and other festivals. ?Wide usage?This metal hair claw is good for a variety of types of hair, especially for securing loose hair or creating a fun look, they are also suitable for parties, working, traveling, and daily using.', 'metal', 'Gold', 'Claw clips', '2025-04-17 20:05:26', NULL),
('Wedding Accessories', 'PR0040', 'Handmade Pearl Floral Bridal Hair Accessories', 'Amelie bridal hair accessories', 350.00, 2025, 'uploads/leaf pins.jpg', 'uploads/leaf pins2.jpg', 'An Elegant bridal needs an elegant pins to make the hair the center of attention ', 'Alloy', 'White', 'Bobby pins', '2025-04-17 20:10:52', NULL),
('Wedding Accessories', 'PR0041', 'Gold & White Biya Kundan Kaan Saharas', 'himami', 1999.00, 2023, 'uploads/LE524_1.jpg', 'uploads/LE524_2.jpg', 'Introducing our exquisite Gold & White Biya Kundan Kaan Saharas, a perfect fusion of traditional and contemporary design. These unique earrings are designed to adorn your ears with grace and elegance, making a statement wherever you go.', 'Pearl', 'Gold', 'Hair chains', '2025-04-17 20:24:56', NULL),
('Daily Use', 'PR0042', 'Handknitted Rainbow Winter Headband for Women - Multi', 'Velvery', 699.00, 2025, 'uploads/handknitted-rainbow-winter-headband-for-women---multi-196345104534055_l.jpg', 'uploads/handknitted-rainbow-winter-headband-for-women---multi-196354785019783_l.jpg', 'Add a vibrant touch to your look with our Multicolor Handwoven Headband – designed exclusively for women who love a mix of style and comfort. Crafted with care using soft, high-quality fabric, this headband features a unique handwoven pattern in an eye-catching blend of colors. Whether you\'re styling your hair for a casual day out, a yoga session, or simply keeping your hair in place at home, this headband offers a secure yet gentle hold. ', 'Wool', 'Multicolor', 'Headbands', '2025-04-29 05:15:17', NULL),
('Daily Use', 'PR0043', 'Knitted Off White Self Design Acrylic Headband', 'Velvery', 499.00, 2024, 'uploads/gerayhead2.jpg', 'uploads/gerayhead1.jpg', 'Add a touch of cozy charm to your look with our Gray Hand Oven Headband, designed especially for women who love both style and comfort. Crafted from soft, breathable materials, this headband offers a snug yet gentle fit, keeping your hair perfectly in place while adding a subtle statement to any outfit. The hand oven (handmade) stitching gives it a unique, artisanal feel, making it perfect for casual outings, lounging at home, or adding an extra layer of warmth during cooler days.', 'Wool', 'Gray', 'Headbands', '2025-04-29 05:19:12', NULL),
('Designer Headbands', 'PR0044', ' Hand Beaded Embellished Knot Headband', 'Sarah', 1500.00, 2024, 'uploads/Blush_color_jeweled_knot_headband_1.jpg', 'uploads/Hand_beaded_blush_jeweled_knot_headband_2.jpg', 'Indulge in luxury with our hand beaded neutral floral knot headband. This unique piece is carefully handmade and adorned with stunning jewels and pearls, making it a must-have for any elegant ensemble. Elevate your style with this beautiful accessory.', 'Fabric', 'Blush', 'Headbands', '2025-04-29 05:27:11', NULL),
('Designer Headbands', 'PR0045', 'Boheme Hand Beaded Knot Headband', 'Twine and Love', 1800.00, 2025, 'uploads/Spring_Summer_Hand_Beaded_Headband_1024x1024@2x.jpg', 'uploads/Seafoam_color_beaded_headband_110x110@2x.jpg', 'Elevate any outfit with our Boheme Hand Beaded Knot Headband! This beautiful headband features intricate hand beading, adding a touch of boho style to your look. A must-have accessory for any fashionista. Stand out in style and make a statement with this unique headband!', 'Fabric', 'Multicolor', 'Headbands', '2025-04-29 05:31:51', NULL),
('Occasional Use ', 'PR0046', 'Temple  Traditional Mathapatti', 'yellowchimes', 1384.00, 2023, 'uploads/wchani1.webp', 'uploads/wchani2webp.webp', 'Embrace timeless elegance with this Temple Traditional Mathapatti, exquisitely crafted for women who adore cultural charm and heritage-inspired jewelry. Designed in a classic South Indian temple style, this Mathapatti features intricate motifs of deities and floral patterns, finely detailed with antique gold finish to enhance its regal appeal.', 'Metal', 'Gold', 'Hair chains', '2025-04-29 05:57:44', NULL),
('Kids ', 'PR0047', ' Cute Cartoon Cat Rubber Bands Elastic Hair Bands', 'Generic', 170.00, 2023, 'uploads/cat1.jpg', 'uploads/cat2.jpg', 'Made of high-quality fabric and acrylic materials, these hair ropes are soft, soft, and elastic, not easy to loosen, and you don\'t need to worry about hurting your hair.\r\nThis elastic hair band has excellent elasticity, not too tight or too loose, giving you a comfortable use experience. Suitable for straight, curly or wavy hair, sparse hair, medium thick hair, etc', 'Rubber', 'Multicolor', 'Mini scrunchies', '2025-04-29 06:13:41', NULL),
('Kids ', 'PR0048', 'White black Cute Panda Fashion Scrunchies Hair Accessories Hair Ties', 'Aimery', 200.00, 2024, 'uploads/panda2.jpg', 'uploads/panda1.jpg', 'High-Quality Materials: Selected High-Quality Plush fabric, Simple style, natural texture. It feels soft and comfortable.\r\nColors: White, and black, 2pcs, suitable for women and girls.\r\nGood Elasticity: These hair ties have great elasticity and are suitable for all hair types, for thick or thin hair, the quality is soft and smooth without damaging your hair.', 'Velvet', 'Multicolor', 'Mini scrunchies', '2025-04-29 06:16:35', NULL),
('Kids ', 'PR0049', 'Bunny Rubber Band Plush Hair Tie', 'FOYTOKI', 180.00, 2025, 'uploads/teddy1.jpg', 'uploads/teddy2.jpg', 'Scrunchies hair rings-- widely applicable occasions: you can wear our hair accessories for various occasions, such as christmas, weddings, birthday, costume parties, ceremonies, and more other activities', 'Plush', 'Brown', 'Scrunchies', '2025-04-29 06:20:46', NULL),
('Kids ', 'PR0050', 'Plush Bunny Hair Clips', 'Juroicessry', 250.00, 2023, 'uploads/bunny claw2.jpg', 'uploads/bunny claw1.jpg', 'ADORABLE DESIGN: Plush bunny hair clips feature cute rabbit faces with soft, fluffy details perfect for Easter and everyday wear.VERSATILE USE: Mini hairpins ideal for securing thin hair, creating playful hairstyles, or adding a whimsical touch to any outfit', 'Plush', 'Pink', 'Alligator clips', '2025-04-29 06:23:57', NULL),
('Wedding Accessories', 'PR0051', 'White Artificial Flowers Hair Vein', 'Hair Flare', 199.00, 2022, 'uploads/vines2.jpg', 'uploads/vines1.jpg', 'It is a reusable product best suiting for weddings and family functions.\r\nThese hair clips/pins can be used with short as well as long hair.\r\nThis product is a perfect gifting option as it gets added to the natural beauty of a women.\r\nPack of 1 Hair Accessories.\r\nHAIR FLARE is manufacturer of handcrafted hair accessories, hair pins, hair clips, clutures,hair bands, braid extension, hair extensions, and artificial flower accessories for wedding and other multiple occasions.', 'Plastic', 'white', 'Hair vines', '2025-04-29 09:46:05', NULL),
('Elegant', 'PR0052', ' Pearl Hair Clutcher ', 'Diversa', 500.00, 2025, 'uploads/pearl claw 1.webp', 'uploads/pearl claw 2.webp', 'This small and pretty hair accessory comes with beautiful pearl tassels that can brighten up any hairstyle. Its high-quality alloy metal and premium plastic made makes the clip fade and rust proof and has strong durability and long-lasting shine. The hair clip is designed with the perfect girth, making it convenient to hold any amount of hair securely and tightly. Owing to its trendy design, the hair clip can be used for any occasion - be it formal, traditional or casual. Its all-inclusive desig', 'Alloy', 'Gold', 'Claw clips', '2025-04-29 09:49:36', NULL),
('Elegant', 'PR0053', 'Boom Bamboo', 'himami', 750.00, 2020, 'uploads/bamboo1.webp', 'uploads/bamboo2.webp', 'This exquisite hairpin draws inspiration from the bamboo’s iconic form, featuring both bamboo nodes and leaves in its design. Measuring approximately 13 centimeters in length and 4 centimeters in width, the hairpin maintains a balanced size that is both noticeable yet subtle when worn. The lightweight construction, weighing about 30 grams, ensures a comfortable fit, allowing the wearer to enjoy a full day of elegance without any discomfort.', 'wood', 'Green', 'Hair sticks', '2025-04-29 09:53:15', NULL),
('Elegant', 'PR0054', 'Hair Claw Clips Pearls ', 'TR CREATION', 230.00, 2023, 'uploads/claw3.webp', 'uploads/claw4.jpg', 'Flower hair clip is suitable for all types of people and all types of hairstyles for all ages. Young girls, little girls, mature women, mothers, etc., can perfectly match this hair barrettes.', 'Alloy', 'Gold', 'Claw clips', '2025-04-29 10:00:26', NULL),
('Luxury', 'PR0055', 'Ariel diamond headband ', 'Vivien Sheriff', 4500.00, 2023, 'uploads/luxu1.webp', 'uploads/luxu2.webp', 'Elevate your elegance with our Luxury Glass Diamond Headband, a dazzling statement accessory crafted for those who appreciate refined glamour. This headband features meticulously arranged high-quality glass diamonds that sparkle with every movement, catching light from every angle.', 'Sliver', 'Sliver', 'Tiaras', '2025-04-29 10:08:19', NULL),
('Luxury', 'PR0056', 'Alexis diamond ', 'Vivien Sheriff', 6058.00, 2025, 'uploads/lux4.webp', 'uploads/lux3.webp', 'Perfect for weddings, parties, formal events, or anytime you want to add a touch of sophistication, this headband transforms any hairstyle into a regal look. Whether paired with flowing curls or a sleek updo, it offers a timeless charm that exudes luxury and grace.', 'Sliver', 'Sliver', 'Headbands', '2025-04-29 10:11:21', NULL),
('Luxury', 'PR0057', 'Aurora diamond ', 'Vivien Sheriff', 7999.00, 2025, 'uploads/lux5.webp', 'uploads/lux6.webp', 'Make a bold yet elegant statement with our Luxury Mixed Gold and Silver Glass Diamond Headband. This exquisite accessory blends warm gold and cool silver tones, creating a striking contrast that complements any outfit. Adorned with shimmering glass diamonds, the headband offers a radiant sparkle that reflects both modern chic and timeless sophistication.', 'Sliver', 'Sliver', 'Headbands', '2025-04-29 10:14:24', NULL),
('Luxury', 'PR0058', 'luxury hair accessories for Women\'s crown bride tiara ', 'ASNORA', 7000.00, 2023, 'uploads/ti1.webp', 'uploads/ti2.avif', 'Make your walk down the aisle unforgettable with our Elegant Bridal Tiara, designed to crown your special day with timeless beauty. Crafted with shimmering rhinestones and delicate metalwork, this tiara offers a perfect balance of sparkle and sophistication.', 'Copper', 'White', 'Tiaras', '2025-04-29 10:20:13', NULL),
('Luxury', 'PR0059', 'Rosegold tiara', 'AiliBride ', 6599.00, 2025, 'uploads/ti4.avif', 'uploads/ti3.webp', 'Elevate your elegance with this exquisite Luxury Rosegold Tiara, a timeless piece designed for modern royalty. Crafted with intricate detailing and a soft rose gold finish, this tiara features shimmering crystals that catch the light with every turn. Perfect for weddings, pageants, proms, or any grand occasion, it adds a touch of regal charm and sophistication. The lightweight yet durable design ensures a comfortable fit, making you feel like a queen all day long.', 'zinc Alloy', 'Rose Gold', 'Tiaras', '2025-04-29 10:29:16', NULL),
('Kids ', 'PR0060', 'Polka Fascinator Headband', 'Forever', 499.00, 2021, 'uploads/fe1.webp', 'uploads/fe2.webp', 'the baby headwraps is made of Cotton Nylon and fits into the growing head of the baby girl. Suitable for 6 months to 3 years baby Light enough: the baby girl headwraps, it\'s light and soft, and doesn\'t put any pressure on the baby girl\'s head. One of the most suitable, stretched soft and fashionable It is also suitable for various occasions, such as birthdays, holidays, Christmas, festival, photo studio and parties. It will be excellent top headband for baby, baby headbands, newborn hospital hat', 'Nylon', 'Pale Pink', 'Fascinators', '2025-04-30 06:46:31', NULL),
('Kids ', 'PR0061', 'Glittering Cute Characters Snap Hair Clips', 'Melbees', 210.00, 2024, 'uploads/cc1.webp', 'uploads/cc2.webp', 'Vibrant Variety: Each set contains an assortment of colorful clips to perfectly match any outfit or mood, allowing for endless styling possibilities.\r\nGentle on Hair: Crafted with a soft cloth covering, these clips ensure no harm to delicate hair, making them ideal for toddlers, teens, and everyone in between.\r\nEasy to Use: Designed for convenience, they can be easily worn and removed, providing a sturdy hold while keeping your child\'s hair in cute styles all day long.\r\nPerfect Gift: These adora', 'Plastic', 'Multicolor', 'Character clips', '2025-04-30 07:00:34', NULL),
('Designer Headbands', 'PR0062', 'Alice - Emerald', 'Vivien Sheriff', 400.00, 2020, 'uploads/ds1.webp', 'uploads/ds2.webp', 'Add a Touch of Elegance with the Emerald Satin Headband\r\nElevate your everyday look with our luxurious Emerald Color Satin Headband. Designed for both comfort and style, this headband features a smooth, glossy satin finish in a rich emerald green hue that adds a pop of sophistication to any outfit. Whether you\'re taming flyaway, styling your hair for a special occasion, or simply accessorizing your daily ensemble, this headband is the perfect choice.', 'Satin', 'Emerald', 'Headbands', '2025-04-30 07:09:09', NULL),
('Designer Headbands', 'PR0063', 'Kundan Studded Sheeshphool Hair Band', 'isharaa', 1200.00, 2023, 'uploads/color head1.webp', 'uploads/color head2.webp', 'Experience pure luxury with exclusive collections of Ishhaara, where the beauty of Kundan meets the quality of brass and Semi-precious stones. Each piece is a work of art, designed to adorn your style. Our pieces brings about your unique personality and taste. Whether it\'s a special occasion or your everyday look, our collection ensures you shine with elegance. Make a statement that\'s all about you with jewelry that embodies luxury and individuality. Shop now to discover the world of fine jewelr', 'Metal', 'Gold', 'Headbands', '2025-04-30 07:12:28', NULL),
('Luxury', 'PR0064', 'Drop Vintage Inspired Intricate Borla', 'Dulari ', 8500.00, 2025, 'uploads/ds4.webp', 'uploads/ds3.webp', 'Add a regal touch to your look with this Drop Vintage Inspired Intricate Borla, a timeless piece that effortlessly blends tradition with elegance. Inspired by royal Indian heritage, this stunning accessory features delicate craftsmanship and ornate detailing that bring a vintage charm to modern styling.', 'Sliver', 'Sliver', 'Hair chains', '2025-04-30 07:16:43', NULL),
('Wedding Accessories', 'PR0065', 'rose flower hair juda Bun', 'Rani', 599.00, 2024, 'uploads/bj1.jpeg', 'uploads/bj2.jpeg', 'Hair Juda (Bun) Hight: 6.00 Cm | Length: 16.00 Cm X Width: 16.00 Cm | Material: Synthetic | Color: Rani | Gross Weight: 104.00 Grams | Package Content: 1 Piece Of Hair Juda (Bun) | Care Instruction : Avoid Heat & Chemicals Like Perfume, Deo, Alcohol, Etc. | Clean With Dry Cotton Cloth | Pack In An Air Tight Container After Use.', 'Synthetic', 'Hot pink', 'Bridal veils', '2025-04-30 07:22:58', NULL),
('Vacation/Beach Vibes', 'PR0066', ' Hair Clips Starfish Bride Hair Accessories ', 'TIKUAJGIFT', 350.00, 2022, 'uploads/bw1.avif', 'uploads/bw2.jpeg', 'These beautiful Clear rhinestone hair pins are a perfect compliment for the wedding party and can easily fit into any hair style.\r\nElegant Crystal Wedding Hair Accessories for Brides and Bridesmaids Beautiful Hair Decoration,Silver Bridal Headpiece Bridal Hair Accessories Hair Pins\r\nFeature:Each crystal hair pin is handmade with crystal,flower & bead,you can wear them separately or in a group for different looks.', 'Shell', 'Multicolor', 'Bobby pins', '2025-04-30 07:27:49', NULL),
('Vacation/Beach Vibes', 'PR0067', 'Pearl SeaShell Hair Piece for Women and Girls', 'haiira', 399.00, 2025, 'uploads/bw3.jpeg', 'uploads/bw4.jpeg', 'These beautiful Clear rhinestone hair pins are a perfect compliment for the wedding party and can easily fit into any hair style.\r\nElegant Crystal Wedding Hair Accessories for Brides and Bridesmaids Beautiful Hair Decoration,Silver Bridal Headpiece Bridal Hair Accessories Hair Pins\r\nFeature:Each crystal hair pin is handmade with crystal,flower & bead,you can wear them separately or in a group for different looks.', 'Shell', 'white', 'Hair clips', '2025-04-30 07:32:01', NULL),
('Vacation/Beach Vibes', 'PR0068', 'White Shell Hair Clip', 'Hamitata', 150.00, 2024, 'uploads/sw5.webp', 'uploads/bw6.jpg', 'Elevate your hairstyle with the delicate charm of our White Shell Hair Clip. Inspired by the ocean’s natural beauty, this clip features a smooth, glossy shell finish that effortlessly adds a touch of coastal elegance to any look. Lightweight yet durable, it holds your hair securely in place while adding a soft, feminine touch—perfect for everyday wear or special occasions. Whether you\'re heading to brunch, the beach, or a night out, this clip brings subtle sophistication to your style.', 'Plastic', 'white', 'Claw clips', '2025-04-30 07:34:32', NULL),
('Vacation/Beach Vibes', 'PR0069', 'Blue Lobster Hair Claw', 'osita', 787.00, 2025, 'uploads/bw8.webp', 'uploads/bw7.webp', 'Add a splash of bold charm to your everyday hairstyles with the Blue Lobster Hair Claw. Designed to combine playful elegance with everyday practicality, this statement claw clip features a unique lobster-inspired silhouette in a striking ocean blue hue. Crafted from high-quality, durable acrylic, it offers a strong grip that holds your hair in place comfortably all day—without pulling or slipping.', 'Plastic', 'Blue', 'Claw clips', '2025-04-30 07:36:58', NULL),
('Vacation/Beach Vibes', 'PR0070', 'Boho Chic Beach Hair Barrette', 'TwinkleStudioHK', 1423.00, 2023, 'uploads/bw9.webp', 'uploads/bw10.webp', 'The item is made from 100% hemp fiber, with the possible exception of thread or fasteners. Hemp requires less water to grow than common alternatives like cotton. It’s naturally pest resistant, which reduces the need for pesticides. Hemp growth has been shown to improve aspects of soil health.\r\n\r\nLinen: The item is made from 100% linen fiber from the flax plant, with the possible exception of thread or fasteners. Flax is a fast-growing plant that requires less water than common alternatives like ', 'Shell', 'wheat', 'Alligator clips', '2025-04-30 07:39:54', NULL),
('Elegant', 'PR0071', 'Elegant Bowknot Shaped Hair Clips', 'Temu', 877.00, 2022, 'uploads/ele2.webp', 'uploads/ele1.webp', 'Turn everyday hairstyles into timeless statements with our Elegant Bowknot Shaped Hair Clips. Designed with delicate precision and a soft feminine flair, these clips feature a charming bowknot silhouette that effortlessly blends style and sophistication.', 'Mesh Ribbon', 'wheat', 'Hair bows', '2025-04-30 07:45:12', NULL),
('Elegant', 'PR0072', 'Elegant Camellia Hair Claw Clip', 'Temu', 250.00, 2025, 'uploads/ele3.webp', 'uploads/ele4.webp', 'Add a touch of timeless charm to your hairstyle with our Elegant Camellia Hair Claw Clip – a vintage-style metal accessory designed for both beauty and function. Crafted with a sophisticated hollow floral design, this claw clip is perfect for elevating your everyday look or adding a graceful finishing touch to a special occasion outfit.', 'Metal', 'Blue', 'Flower clips', '2025-04-30 07:47:59', NULL),
('Elegant', 'PR0073', ' Elegant Vintage Alloy Hair Claw Clip with Faux Pearl and Moon Phases', 'Temu', 1800.00, 2022, 'uploads/ele7.webp', 'uploads/ele6.webp', 'Crafted with intricate moon phase detailing and a lustrous faux pearl centerpiece, this timeless accessory blends vintage allure with a touch of mystique. Made from durable alloy, the clip offers a secure yet gentle grip, keeping your hair perfectly in place throughout the day. Whether you\'re dressing up for a special occasion or adding flair to your everyday look, this moon-inspired hair claw is the perfect finishing touch.', 'Alloy', 'Black', 'Claw clips', '2025-04-30 07:51:54', NULL),
('Elegant', 'PR0074', 'Elegant Butterfly Hair Clip with Rhinestones and Beads ', 'Temu', 499.00, 2025, 'uploads/ele9.webp', 'uploads/ele10.webp', 'Elevate your look with our Elegant Butterfly Hair Clip, a delicate fusion of charm and sophistication. Crafted with shimmering rhinestones and intricately placed beads, this clip captures the graceful beauty of a butterfly in flight. The lightweight design ensures comfortable all-day wear, while the secure clasp keeps your hairstyle perfectly in place.', 'Resin', 'Pale Pink', 'Claw clips', '2025-04-30 07:55:24', NULL),
('Daily Use', 'PR0075', 'Korean Style Mesh Flower Hair Tie for Women', 'himami', 350.00, 2023, 'uploads/du1.webp', 'uploads/du2.webp', 'Add a touch of charm and sophistication to your hairstyle with our Korean Style Mesh Flower Hair Tie for Women. Crafted with delicate mesh fabric, this floral hair accessory combines beauty and practicality, making it perfect for both casual and special occasions.', 'Mesh Ribbon', 'white', 'Scrunchies', '2025-04-30 08:17:55', NULL),
('Daily Use', 'PR0076', ' Braided Headbands And Elastic Ponytail Holders', 'NumaiDesigns', 150.00, 2024, 'uploads/du3.webp', 'uploads/du4.webp', 'Elevate your everyday hairstyle with our Braided Headbands and Elastic Ponytail Holders – the perfect blend of fashion and function. Whether you\'re heading to work, school, the gym, or a casual outing, these accessories are designed to keep your hair secure while adding a stylish touch.\r\n\r\n', 'Fabric', 'Multicolor', 'Elastic hair ties', '2025-04-30 08:20:15', NULL),
('Designer Headbands', 'PR0077', ' Elegant Princess Resin Flower & Leaf Rhinestone Headband', 'Temu', 2500.00, 2022, 'uploads/dw11.webp', 'uploads/dw12.webp', '\r\nEmbrace elegance and grace with our Elegant Princess Resin Flower & Leaf Rhinestone Headband, the perfect blend of timeless charm and modern sparkle. Designed for those who love a delicate yet glamorous finish, this headband features intricately crafted resin flowers, shimmering rhinestones, and metallic leaf accents that create a regal, feminine look.', 'Metal', 'Gold', 'Headbands', '2025-04-30 08:28:19', NULL),
('Designer Headbands', 'PR0078', 'Elegant Zinc Alloy Headband for Women', 'himami', 650.00, 2023, 'uploads/dw14.webp', 'uploads/dw13.webp', 'Elevate your style effortlessly with our Elegant Zinc Alloy Headband for Women — a timeless accessory designed to bring sophistication and charm to any outfit. Crafted from premium zinc alloy, this headband offers a perfect balance of durability and delicate shine. Its sleek, modern design complements both casual and formal wear, making it a versatile addition to your accessory collection.', 'Alloy', 'Gold', 'Headbands', '2025-04-30 08:32:07', NULL),
('Wedding Accessories', 'PR0079', 'Enchanting Blue Flower Hair Combs', 'Vivien Sheriff', 1999.00, 2025, 'uploads/wa2.webp', 'uploads/wa1.webp', 'Add a touch of magic to your hairstyle with our Enchanting Blue Flower Hair Combs. Delicately handcrafted with intricate floral details and accented with shimmering blue petals, these combs bring a dreamy, romantic charm to any look. Perfect for weddings, festive occasions, or simply elevating your everyday style, they slide in effortlessly and hold your hair securely in place without pulling or snagging.', 'Alloy', 'Pale Blue', 'Hair combs', '2025-04-30 08:37:44', NULL),
('Wedding Accessories', 'PR0080', ' Bow Head Veil White Ribbon Edge ', 'himami', 465.00, 2023, 'uploads/wa3.webp', 'uploads/wa4.webp', 'Add a touch of grace and charm to your special occasion with our Bow Head Veil featuring a delicate white ribbon edge. This elegant accessory combines classic beauty with modern simplicity, making it perfect for weddings, first communions, christenings, or any celebration that calls for a refined look.', 'Mesh Ribbon', 'white', 'Hair bows', '2025-04-30 08:42:30', NULL),
('Kids ', 'PR0081', ' Princess Hair Clips', 'Temu', 200.00, 2024, 'uploads/kd1.webp', 'uploads/kd2.webp', 'Turn every day into a fairytale with our Princess Hair Clips – the perfect blend of elegance, sparkle, and charm. Designed for little queens and grown-up glam-lovers alike, these clips feature delicate detailing, shimmering embellishments, and soft pastel tones that elevate any hairstyle with a magical touch.', 'Plastic', 'Multicolor', 'Baby headbands', '2025-04-30 08:47:53', NULL),
('Luxury', 'PR0082', 'Cute Rabbit Bear Rhinestone Hair Ties Hair Accessories', 'Hokaiyo', 1240.00, 2023, 'uploads/luxi1.webp', 'uploads/lux2.webp', 'Elevate your everyday look with these Cute Rabbit & Bear Rhinestone Hair Ties—the perfect blend of playful design and dazzling detail. Featuring adorable rabbit and bear charms adorned with shimmering rhinestones, these hair ties are both functional and fashionable. Made with strong elastic for a secure hold, they’re gentle on your hair while adding a touch of sparkle to any ponytail or bun.', 'Crystal', 'Pink', 'Elastic hair ties', '2025-04-30 08:51:51', NULL),
('Luxury', 'PR0083', 'A Sunflower Crown Bridal Headpiece ', 'kokkato', 1240.00, 2023, 'uploads/luxi3.webp', 'uploads/luxi4.webp', 'Elevate your everyday look with these Cute Rabbit & Bear Rhinestone Hair Ties—the perfect blend of playful design and dazzling detail. Featuring adorable rabbit and bear charms adorned with shimmering rhinestones, these hair ties are both functional and fashionable. Made with strong elastic for a secure hold, they’re gentle on your hair while adding a touch of sparkle to any ponytail or bun.', 'Crystal', 'white', 'Tiaras', '2025-04-30 08:53:16', NULL),
('Kids ', 'PR0084', ' Colorful Beads Phone Line Hair Ties', 'sanam', 240.00, 2022, 'uploads/kid2.webp', 'uploads/kid1.webp', 'Add a fun and stylish touch to your hair routine with these Colorful Beads Phone Line Hair Ties. Made with durable, flexible phone-line material, these hair ties provide a strong hold without damaging your hair. The vibrant, multicolored beads add a pop of color, making them not only functional but also a perfect accessory for any look. Whether you\'re going for a casual ponytail or a chic updo, these hair ties are the ideal choice for a secure, all-day hold. They\'re gentle on your hair, prevent ', 'Silicon', 'Multicolor', 'Spiral hair ties', '2025-04-30 09:04:04', NULL),
('Occasional Use ', 'PR0085', 'Golden Alloy Hair Rope Set', 'Vivien Sheriff', 540.00, 2023, 'uploads/oca1.webp', 'uploads/oca2.webp', 'Add a touch of elegance and charm to your hair styling with our Golden Alloy Hair Rope Set. Crafted from high-quality, durable alloy, these hair ropes offer a perfect blend of strength and beauty. Whether you\'re going for a chic ponytail, a messy bun, or an elegant braid, these ropes hold your hair securely in place while adding a luxurious golden shine to your look.', 'Alloy', 'Gold', 'Hair donuts', '2025-04-30 09:07:23', NULL),
('Occasional Use ', 'PR0086', 'Vintage Beaded Spiral Hair Tie', 'fanito', 534.00, 2025, 'uploads/oca3.webp', 'uploads/oca4.webp', 'Add a touch of elegance and charm to your hair styling routine with our Vintage Beaded Spiral Hair Tie. This unique accessory combines classic beauty with modern functionality, featuring a delicate spiral design adorned with intricate beads for a sophisticated, vintage-inspired look.\r\n\r\nPerfect for all hair types, this hair tie is both strong and gentle, offering a secure hold without causing damage or leaving creases. Whether you\'re styling a casual ponytail, bun, or simply need to keep your ha', 'Resin', 'Maroon', 'Spiral hair ties', '2025-04-30 09:14:26', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `email`, `password`) VALUES
(1, 'admin@gmail.com', 'admin123');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` varchar(255) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_selected` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`cart_id`, `user_id`, `product_id`, `quantity`, `created_at`, `is_selected`) VALUES
(317, 26, '546', 1, '2025-04-20 21:07:14', 1),
(412, 25, 'PR0085', 1, '2025-05-02 05:15:57', 1),
(413, 25, 'PR0084', 1, '2025-05-02 05:15:58', 1),
(414, 25, 'PR0037', 2, '2025-08-30 16:08:22', 1);

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `coupon_id` int(11) NOT NULL,
  `coupon_code` varchar(50) NOT NULL,
  `discount_type` enum('percentage','fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `max_discount` decimal(10,2) DEFAULT NULL,
  `min_order_value` decimal(10,2) DEFAULT 0.00,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `is_one_time` tinyint(1) DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coupons`
--

INSERT INTO `coupons` (`coupon_id`, `coupon_code`, `discount_type`, `discount_value`, `max_discount`, `min_order_value`, `start_date`, `end_date`, `is_active`, `is_one_time`, `description`, `created_at`) VALUES
(1, 'HAIRLOVE15', 'percentage', 15.00, 500.00, 0.00, '2025-04-14', '2030-12-31', 1, 1, '15% off on first order (max discount ₹500)', '2025-04-14 14:32:29'),
(3, 'HAPPY01', 'fixed', 300.00, 0.00, 1200.00, '2025-04-15', '2025-05-15', 1, 1, 'be a happy customer with joy ', '2025-04-15 06:47:40');

-- --------------------------------------------------------

--
-- Table structure for table `coupon_usage`
--

CREATE TABLE `coupon_usage` (
  `usage_id` int(11) NOT NULL,
  `coupon_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `used_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coupon_usage`
--

INSERT INTO `coupon_usage` (`usage_id`, `coupon_id`, `user_id`, `order_id`, `used_at`) VALUES
(13, 1, 32, 20250028, '2025-04-30 19:36:03');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_address` varchar(255) NOT NULL,
  `contact_info` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `dealer`
--

CREATE TABLE `dealer` (
  `dealer_id` varchar(255) NOT NULL,
  `dealer_name` varchar(255) NOT NULL,
  `contact_info` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dealer`
--

INSERT INTO `dealer` (`dealer_id`, `dealer_name`, `contact_info`, `address`) VALUES
('DLR-00001', 'Rajesh ', '9876543210', ' 45, MG Road, Near City Mall, Bangalore, Karnataka, 560001, India'),
('DLR-00002', 'Ankit Desai', '9988766554', '8, Shanti Residency, Near ISKCON Temple, Ahmedabad, Gujarat, 380015, India'),
('DLR-00003', 'Priya ', '9123456789', '12A, Lajpat Nagar, Opposite Central Park, New Delhi, Delhi, 110024, India'),
('DLR-00004', 'Karthik ', '9361244567', 'No. 18, Valluvar Street, Near Anna Nagar Arch, Madurai, Tamil Nadu, 625020, India'),
('DLR-00005', 'Divya Natarajan', '9876432109', ' 34, Bharathi Park Road, Saibaba Colony, Coimbatore, Tamil Nadu, 641011,  India'),
('DLR-00006', 'Aravind ', '9012345678', 'No. 7, Trichy Road, Near Chathiram Bus Stand, Tiruchirappalli (Trichy),  Tamil Nadu, 620002, India'),
('DLR-00007', 'Style & Shine Traders', '9920067890', '22B, Laxmi Industrial , Estate, Andheri West, Mumbai, Maharashtra , 400053, India'),
('DLR-00008', 'Hair Bling Distributors', '9831024680', '13, 1st Floor, Gariahat Market, Kolkata,  West Bengal, 700029, India'),
('DLR-00009', 'Chic Trends Wholesale', '9789013579', '9A, T. Nagar, ,  Commercial Complex , Chennai, Tamil Nadu  , 600017, India'),
('DLR-00010', 'Glamour Touch Enterprises', '9811122556', '2nd Floor,  Rajouri Garden Market,  New Delhi,  New Delhi , 110027, India'),
('DLR-00011', 'Trendy Locks Suppliers', '9766688990', 'Shop No. 45, Near City Mall, Fashion Street, Camp Area , Pune,  Maharashtra'),
('DLR-00012', 'Glow & Go Distributors ', '9826033445', '18/2, Ashok Nagar, Bhawarkua Indore, Madhya Pradesh, 452014 , India'),
('DLR-00013', 'Silken Touch India Pvt. Ltd.', '9745012388', ' 34, Panampilly Nagar , Kochi,  Kerala , 682036, India');

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `product_id` varchar(255) NOT NULL,
  `quantity` int(11) DEFAULT 0,
  `price_dis` double(10,2) DEFAULT 0.00,
  `dis_type` enum('percentage','fixed') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`product_id`, `quantity`, `price_dis`, `dis_type`) VALUES
('234', 28, 0.00, 'percentage'),
('235', 25, 0.00, 'percentage'),
('111', 26, 29.00, 'fixed'),
('236', 27, 20.00, 'percentage'),
('237', 30, 10.00, 'percentage'),
('212', 24, 0.00, 'percentage'),
('1234', 23, 0.00, 'percentage'),
('546', 24, 20.00, 'percentage'),
('PR0035', 20, 15.00, 'percentage'),
('PR0037', 20, 20.00, 'percentage'),
('PR0036', 25, 0.00, 'percentage'),
('PR0039', 30, 0.00, 'percentage'),
('PR0040', 30, 0.00, 'percentage'),
('PR0041', 29, 15.00, 'percentage'),
('PR0038', 30, 0.00, 'percentage'),
('PR0042', 30, 0.00, 'percentage'),
('PR0043', 30, 0.00, 'percentage'),
('PR0044', 30, 0.00, 'percentage'),
('PR0045', 30, 0.00, 'percentage'),
('PR0046', 29, 0.00, 'percentage'),
('PR0047', 30, 0.00, 'percentage'),
('PR0048', 29, 0.00, 'percentage'),
('PR0049', 30, 0.00, 'percentage'),
('PR0050', 30, 0.00, 'percentage'),
('PR0051', 30, 0.00, 'percentage'),
('PR0052', 30, 200.00, 'fixed'),
('PR0053', 30, 0.00, 'percentage'),
('PR0054', 30, 0.00, 'percentage'),
('PR0055', 19, 0.00, 'percentage'),
('PR0056', 30, 0.00, 'percentage'),
('PR0057', 20, 0.00, 'percentage'),
('PR0058', 20, 0.00, 'percentage'),
('PR0059', 20, 0.00, 'percentage'),
('PR0060', 20, 10.00, 'percentage'),
('PR0061', 30, 0.00, 'percentage'),
('PR0062', 20, 0.00, 'percentage'),
('PR0063', 19, 0.00, 'percentage'),
('PR0064', 15, 10.00, 'percentage'),
('PR0065', 20, 0.00, 'percentage'),
('PR0066', 20, 0.00, 'percentage'),
('PR0067', 15, 0.00, 'percentage'),
('PR0068', 15, 0.00, 'percentage'),
('PR0069', 15, 0.00, 'percentage'),
('PR0070', 20, 0.00, 'percentage'),
('PR0071', 19, 0.00, 'percentage'),
('PR0072', 20, 0.00, 'percentage'),
('PR0073', 19, 0.00, 'percentage'),
('PR0074', 15, 0.00, 'percentage'),
('PR0075', 15, 0.00, 'percentage'),
('PR0076', 15, 0.00, 'percentage'),
('PR0077', 20, 0.00, 'percentage'),
('PR0078', 19, 200.00, 'fixed'),
('PR0079', 12, 0.00, 'percentage'),
('PR0080', 15, 0.00, 'percentage'),
('PR0081', 20, 0.00, 'percentage'),
('PR0082', 19, 0.00, 'percentage'),
('PR0083', 14, 200.00, 'fixed'),
('PR0084', 19, 0.00, 'percentage'),
('PR0085', 5, 200.00, 'fixed');

--
-- Triggers `inventory`
--
DELIMITER $$
CREATE TRIGGER `check_price_drops` AFTER UPDATE ON `inventory` FOR EACH ROW BEGIN
    DECLARE new_price DECIMAL(10,2);
    DECLARE old_price DECIMAL(10,2);
    DECLARE product_price DECIMAL(10,2);
    
    -- Get the product's base price
    SELECT price_mrp INTO product_price FROM add_product WHERE product_id = NEW.product_id;
    
    -- Calculate new price
    IF NEW.dis_type = 'percentage' THEN
        SET new_price = product_price * (1 - NEW.price_dis / 100);
    ELSEIF NEW.dis_type = 'fixed' THEN
        SET new_price = product_price - NEW.price_dis;
    ELSE
        SET new_price = product_price;
    END IF;
    
    -- Calculate old price
    IF OLD.dis_type = 'percentage' THEN
        SET old_price = product_price * (1 - OLD.price_dis / 100);
    ELSEIF OLD.dis_type = 'fixed' THEN
        SET old_price = product_price - OLD.price_dis;
    ELSE
        SET old_price = product_price;
    END IF;
    
    -- If price decreased, check for alerts
    IF new_price < old_price THEN
        -- Insert notifications for users who have price alerts for this product
        INSERT INTO price_drop_notifications (user_id, product_id, original_price, new_price, created_at)
        SELECT pa.user_id, NEW.product_id, old_price, new_price, NOW()
        FROM price_alerts pa
        WHERE pa.product_id = NEW.product_id 
        AND pa.is_active = 1
        AND (pa.desired_price IS NULL OR new_price <= pa.desired_price);
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_after_discount` AFTER UPDATE ON `inventory` FOR EACH ROW BEGIN
    -- Declare discounted_price variable inside the BEGIN block
    DECLARE discounted_price DECIMAL(10,2);

    -- Check if the updated book_id exists in the add_book table
    IF OLD.product_id = NEW.product_id THEN

        -- Check the discount type and calculate the after_discount price
        IF NEW.dis_type = 'percentage' THEN
            SET discounted_price = (SELECT price_mrp FROM add_product WHERE product_id = NEW.product_id) * (1 - NEW.price_dis / 100);
        ELSEIF NEW.dis_type = 'fixed' THEN
            SET discounted_price = (SELECT price_mrp FROM add_product WHERE product_id = NEW.product_id) - NEW.price_dis;
        END IF;
        
        -- You can remove the following UPDATE statement
        -- UPDATE add_product
        -- SET after_discount = discounted_price
        -- WHERE product_id = NEW.product_id;

    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `newaddress`
--

CREATE TABLE `newaddress` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `flat_no` varchar(255) DEFAULT NULL,
  `street1` varchar(255) DEFAULT NULL,
  `street2` varchar(255) DEFAULT NULL,
  `area` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `landmark` varchar(255) DEFAULT NULL,
  `pincode` varchar(255) DEFAULT NULL,
  `address_name` varchar(100) NOT NULL DEFAULT 'Other',
  `is_default` tinyint(1) DEFAULT 0,
  `phone` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_line_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `order_date` datetime NOT NULL,
  `bill_no` varchar(10) NOT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_address` text NOT NULL,
  `contact_info` varchar(255) NOT NULL,
  `tracking_status` varchar(50) NOT NULL DEFAULT 'Processing',
  `last_status_update` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `password_reset`
--

CREATE TABLE `password_reset` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `price_alerts`
--

CREATE TABLE `price_alerts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` varchar(255) NOT NULL,
  `desired_price` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `price_drop_notifications`
--

CREATE TABLE `price_drop_notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` varchar(255) NOT NULL,
  `current_price` decimal(10,2) DEFAULT NULL,
  `original_price` decimal(10,2) NOT NULL,
  `new_price` decimal(10,2) DEFAULT NULL,
  `is_alert_active` tinyint(1) DEFAULT 1,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_notifications`
--

CREATE TABLE `product_notifications` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `product_id` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL,
  `notified` tinyint(1) DEFAULT 0,
  `notified_at` datetime DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_reviews`
--

CREATE TABLE `product_reviews` (
  `review_id` int(11) NOT NULL,
  `product_id` varchar(255) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `purchase`
--

CREATE TABLE `purchase` (
  `purchase_id` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `bill_no` varchar(100) NOT NULL,
  `payment_type` varchar(50) NOT NULL,
  `product_id` varchar(255) NOT NULL,
  `dealer_id` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `purchase_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase`
--

INSERT INTO `purchase` (`purchase_id`, `date`, `bill_no`, `payment_type`, `product_id`, `dealer_id`, `quantity`, `purchase_price`) VALUES
('PUR00001', '2025-04-01', '000001', 'Credit Card', '234', 'DLR-00001', 10, 4300.00),
('PUR00002', '2025-04-06', '000002', 'Credit Card', '234', 'DLR-00002', 20, 4000.00),
('PUR00003', '2025-04-05', '000003', 'Cash', '235', 'DLR-00004', 20, 5400.00),
('PUR00004', '2025-04-06', '000004', 'Cash', '235', 'DLR-00006', 10, 6400.00),
('PUR00005', '2025-04-06', '000005', 'Cash', '111', 'DLR-00005', 30, 10000.00),
('PUR00006', '2025-04-05', '000006', 'Credit Card', '236', 'DLR-00003', 30, 25000.00),
('PUR00007', '2025-04-07', '000007', 'Cash', '212', 'DLR-00004', 30, 1500.00),
('PUR00008', '2025-04-12', '000008', 'Credit Card', '1234', 'DLR-00001', 30, 7500.00),
('PUR00009', '2025-04-12', '000009', 'Cash', '546', 'DLR-00004', 30, 68890.00),
('PUR00010', '2025-04-12', '000010', 'Cash', 'PR0035', 'DLR-00006', 30, 23000.00),
('PUR00011', '2025-04-14', '000011', 'Cash', 'PR0037', 'DLR-00005', 30, 9000.00),
('PUR00012', '2025-04-14', '000012', 'Credit Card', 'PR0036', 'DLR-00003', 30, 24020.00),
('PUR00013', '2025-04-27', '000013', 'Credit Card', 'PR0039', 'DLR-00003', 30, 40000.00),
('PUR00014', '2025-04-27', '000014', 'Credit Card', 'PR0040', 'DLR-00002', 30, 9887.00),
('PUR00015', '2025-04-30', '000015', 'Credit Card', '237', 'DLR-00013', 30, 16000.00),
('PUR00016', '2025-04-27', '000016', 'Cash', 'PR0038', 'DLR-00008', 30, 20000.00),
('PUR00017', '2025-04-29', '000017', 'Credit Card', 'PR0041', 'DLR-00009', 30, 40000.00),
('PUR00018', '2025-04-30', '000018', 'Credit Card', 'PR0042', 'DLR-00010', 30, 20970.00),
('PUR00019', '2025-04-22', '000019', 'Cash', 'PR0043', 'DLR-00012', 30, 14970.00),
('PUR00020', '2025-04-20', '000020', 'Credit Card', 'PR0044', 'DLR-00011', 30, 45000.00),
('PUR00021', '2025-04-19', '000021', 'Credit Card', 'PR0045', 'DLR-00003', 30, 54000.00),
('PUR00022', '2025-04-22', '000022', 'Cash', 'PR0046', 'DLR-00005', 30, 41520.00),
('PUR00023', '2025-04-27', '000023', 'Cash', 'PR0047', 'DLR-00011', 30, 5100.00),
('PUR00024', '2025-04-27', '000024', 'Credit Card', 'PR0048', 'DLR-00009', 30, 6000.00),
('PUR00025', '2025-04-27', '000025', 'Credit Card', 'PR0049', 'DLR-00002', 30, 5400.00),
('PUR00026', '2025-04-27', '000026', 'Cash', 'PR0050', 'DLR-00006', 30, 7500.00),
('PUR00027', '2025-04-25', '000027', 'Cash', 'PR0051', 'DLR-00009', 30, 5970.00),
('PUR00028', '2025-04-29', '000028', 'Credit Card', 'PR0056', 'DLR-00005', 30, 15000.00),
('PUR00029', '2025-04-29', '000029', 'Credit Card', 'PR0052', 'DLR-00010', 30, 15000.00),
('PUR00030', '2025-04-29', '000030', 'Cash', 'PR0053', 'DLR-00006', 30, 22500.00),
('PUR00031', '2025-04-29', '000031', 'Cash', 'PR0054', 'DLR-00005', 30, 6900.00),
('PUR00032', '2025-04-22', '000032', 'Credit Card', 'PR0055', 'DLR-00013', 20, 90000.00),
('PUR00033', '2025-04-29', '000033', 'Credit Card', 'PR0057', 'DLR-00009', 20, 43000.00),
('PUR00034', '2025-04-28', '000034', 'Cash', 'PR0058', 'DLR-00012', 20, 27000.00),
('PUR00035', '2025-08-23', '000035', 'Credit Card', 'PR0059', 'DLR-00002', 20, 3876.00),
('PUR00036', '2025-04-30', '000036', 'Cash', 'PR0060', 'DLR-00008', 20, 43233.00),
('PUR00037', '2025-04-30', '000037', 'Credit Card', 'PR0061', 'DLR-00001', 30, 15776.00),
('PUR00038', '2025-04-30', '000038', 'Cash', 'PR0062', 'DLR-00009', 20, 8000.00),
('PUR00039', '2025-04-29', '000039', 'Cash', 'PR0063', 'DLR-00008', 20, 7000.00),
('PUR00040', '2025-04-30', '000040', 'Cash', 'PR0064', 'DLR-00007', 15, 123200.00),
('PUR00041', '2025-04-30', '000041', 'Credit Card', 'PR0065', 'DLR-00003', 20, 11980.00),
('PUR00042', '2025-04-30', '000042', 'Cash', 'PR0066', 'DLR-00013', 20, 3000.00),
('PUR00043', '2025-04-30', '000043', 'Cash', 'PR0067', 'DLR-00005', 15, 5985.00),
('PUR00044', '2025-04-30', '000044', 'Credit Card', 'PR0068', 'DLR-00008', 15, 2200.00),
('PUR00045', '2025-04-30', '000045', 'Cash', 'PR0069', 'DLR-00010', 15, 11805.00),
('PUR00046', '2025-04-30', '000046', 'Cash', 'PR0070', 'DLR-00003', 20, 20000.00),
('PUR00047', '2025-04-30', '000047', 'Credit Card', 'PR0071', 'DLR-00009', 20, 28988.00),
('PUR00048', '2025-04-30', '000048', 'Credit Card', 'PR0072', 'DLR-00011', 20, 34566.00),
('PUR00049', '2025-04-30', '000049', 'Cash', 'PR0073', 'DLR-00009', 20, 20076.00),
('PUR00050', '2025-04-30', '000050', 'Cash', 'PR0074', 'DLR-00007', 15, 70000.00),
('PUR00051', '2025-04-30', '000051', 'Cash', 'PR0075', 'DLR-00013', 15, 5764.00),
('PUR00052', '2025-04-30', '000052', 'Credit Card', 'PR0076', 'DLR-00003', 15, 20878.00),
('PUR00053', '2025-04-30', '000053', 'Cash', 'PR0077', 'DLR-00005', 20, 23454.00),
('PUR00054', '2025-04-30', '000054', 'Cash', 'PR0078', 'DLR-00004', 20, 45342.00),
('PUR00055', '2025-04-30', '000055', 'Cash', 'PR0079', 'DLR-00003', 15, 29878.00),
('PUR00056', '2025-04-30', '000056', 'Cash', 'PR0080', 'DLR-00011', 15, 23445.00),
('PUR00057', '2025-04-30', '000057', 'Cash', 'PR0081', 'DLR-00006', 20, 45353.00),
('PUR00058', '2025-04-30', '000058', 'Credit Card', 'PR0082', 'DLR-00003', 20, 38453.00),
('PUR00059', '2025-04-30', '000059', 'Cash', 'PR0083', 'DLR-00009', 15, 45636.00),
('PUR00060', '2025-04-30', '000060', 'Credit Card', 'PR0084', 'DLR-00002', 20, 20000.00),
('PUR00061', '2025-04-30', '000061', 'Cash', 'PR0085', 'DLR-00013', 5, 23352.00),
('PUR00062', '2025-04-30', '000062', 'Credit Card', 'PR0085', 'DLR-00007', 5, 5600.00);

--
-- Triggers `purchase`
--
DELIMITER $$
CREATE TRIGGER `after_purchase_delete` AFTER DELETE ON `purchase` FOR EACH ROW BEGIN
    -- Subtract the quantity from the inventory when a purchase is deleted
    UPDATE inventory
    SET quantity = quantity - OLD.quantity
    WHERE product_id = OLD.product_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_purchase_insert` AFTER INSERT ON `purchase` FOR EACH ROW BEGIN
    UPDATE inventory 
    SET quantity = quantity + NEW.quantity
    WHERE product_id = NEW.product_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_purchase_update` AFTER UPDATE ON `purchase` FOR EACH ROW BEGIN
    -- Adjust inventory based on the quantity change
    UPDATE inventory
    SET quantity = quantity + (NEW.quantity - OLD.quantity)
    WHERE product_id = NEW.product_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `remember_tokens`
--

CREATE TABLE `remember_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `sale_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `bill_no` varchar(100) NOT NULL,
  `payment_type` varchar(50) NOT NULL,
  `product_id` varchar(255) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `sold_price` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `payment_details` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;




--
-- Triggers `sales`
--
DELIMITER $$
CREATE TRIGGER `after_sale_delete` AFTER DELETE ON `sales` FOR EACH ROW BEGIN
    -- Add back the quantity to the inventory when a sale is deleted
    UPDATE inventory
    SET quantity = quantity + OLD.quantity
    WHERE product_id = OLD.product_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_sale_insert` AFTER INSERT ON `sales` FOR EACH ROW BEGIN
    UPDATE inventory 
    SET quantity = quantity - NEW.quantity
    WHERE product_id = NEW.product_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_sale_update` AFTER UPDATE ON `sales` FOR EACH ROW BEGIN
    -- Adjust inventory based on the quantity change
    UPDATE inventory
    SET quantity = quantity - (NEW.quantity - OLD.quantity)
    WHERE product_id = NEW.product_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `save_for_later`
--

CREATE TABLE `save_for_later` (
  `save_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` varchar(255) NOT NULL,
  `date_saved` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `save_for_later`
--

INSERT INTO `save_for_later` (`save_id`, `user_id`, `product_id`, `date_saved`) VALUES
(54, 27, 'PR0035', '2025-04-23 14:59:00'),
(59, 25, '111', '2025-05-02 05:15:46');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `phone` varchar(255) NOT NULL,
  `flat_no` varchar(50) NOT NULL,
  `street1` varchar(100) NOT NULL,
  `street2` varchar(100) NOT NULL,
  `area` varchar(100) NOT NULL,
  `city` varchar(50) NOT NULL,
  `state` varchar(50) NOT NULL,
  `landmark` varchar(100) NOT NULL,
  `pincode` varchar(10) NOT NULL,
  `is_default` tinyint(1) DEFAULT 1,
  `address_name` varchar(100) DEFAULT 'Home'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` varchar(255) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `yes` tinyint(1) DEFAULT 0,
  `priority` enum('low','medium','high') DEFAULT 'medium',
  `reminder_date` date DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



--
-- Indexes for dumped tables
--

--
-- Indexes for table `add_product`
--
ALTER TABLE `add_product`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`coupon_id`),
  ADD UNIQUE KEY `coupon_code` (`coupon_code`);

--
-- Indexes for table `coupon_usage`
--
ALTER TABLE `coupon_usage`
  ADD PRIMARY KEY (`usage_id`),
  ADD KEY `coupon_id` (`coupon_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `customer_id` (`customer_id`);

--
-- Indexes for table `newaddress`
--
ALTER TABLE `newaddress`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_line_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `password_reset`
--
ALTER TABLE `password_reset`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`),
  ADD KEY `token` (`token`);

--
-- Indexes for table `price_alerts`
--
ALTER TABLE `price_alerts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_product` (`user_id`,`product_id`);

--
-- Indexes for table `price_drop_notifications`
--
ALTER TABLE `price_drop_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `product_notifications`
--
ALTER TABLE `product_notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_notification` (`user_id`,`product_id`);

--
-- Indexes for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `save_for_later`
--
ALTER TABLE `save_for_later`
  ADD PRIMARY KEY (`save_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=415;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `coupon_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `coupon_usage`
--
ALTER TABLE `coupon_usage`
  MODIFY `usage_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `newaddress`
--
ALTER TABLE `newaddress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_line_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=98;

--
-- AUTO_INCREMENT for table `password_reset`
--
ALTER TABLE `password_reset`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `price_alerts`
--
ALTER TABLE `price_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `price_drop_notifications`
--
ALTER TABLE `price_drop_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `product_notifications`
--
ALTER TABLE `product_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `product_reviews`
--
ALTER TABLE `product_reviews`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `save_for_later`
--
ALTER TABLE `save_for_later`
  MODIFY `save_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=217;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `coupon_usage`
--
ALTER TABLE `coupon_usage`
  ADD CONSTRAINT `coupon_usage_ibfk_1` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`coupon_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coupon_usage_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD CONSTRAINT `product_reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `add_product` (`product_id`),
  ADD CONSTRAINT `product_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD CONSTRAINT `remember_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
