-- Create card_designs table
CREATE TABLE IF NOT EXISTS card_designs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(50) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description TEXT,
    features TEXT,
    image_path VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert some sample card designs
INSERT INTO card_designs (title, category, price, description, features, image_path) VALUES
('Elegant Wedding Invitation', 'wedding', 75000, 'Beautiful traditional wedding invitation with gold accents', 'Customizable text\nHigh-quality print\nGold foil details\nDigital delivery\nMultiple language support', 'assets/images/card_designs/wedding_elegant.jpg'),

('Modern Birthday Card', 'birthday', 25000, 'Contemporary birthday invitation with vibrant colors', 'Colorful design\nAge customization\nPhoto integration\nDigital format\nSocial media ready', 'assets/images/card_designs/birthday_modern.jpg'),

('Corporate Event Invitation', 'corporate', 50000, 'Professional corporate event invitation', 'Company branding\nFormal design\nContact details\nAgenda integration\nQR code support', 'assets/images/card_designs/corporate_professional.jpg'),

('Graduation Ceremony Card', 'graduation', 40000, 'Celebratory graduation invitation design', 'Academic theme\nPhoto placement\nAchievement highlights\nFamily-friendly\nPrintable format', 'assets/images/card_designs/graduation_celebration.jpg'),

('Farewell Send-off Card', 'sendoff', 30000, 'Heartfelt send-off invitation design', 'Emotional design\nMemory highlights\nGroup photo space\nWell wishes section\nKeepsake quality', 'assets/images/card_designs/sendoff_heartfelt.jpg'),

('Anniversary Celebration', 'anniversary', 45000, 'Romantic anniversary invitation', 'Romantic theme\nCouple photo space\nTimeline integration\nElegant typography\nLove quotes', 'assets/images/card_designs/anniversary_romantic.jpg'),

('Baby Shower Invitation', 'baby_shower', 35000, 'Cute baby shower invitation design', 'Baby theme\nGender options\nGift registry info\nPlayful colors\nFamily-oriented', 'assets/images/card_designs/baby_shower_cute.jpg'),

('Cultural Festival Card', 'cultural', 55000, 'Traditional Tanzanian cultural event invitation', 'Cultural patterns\nTraditional colors\nSwahili text support\nCultural symbols\nFestival details', 'assets/images/card_designs/cultural_traditional.jpg');