
USE tourist_guide;

ALTER TABLE bookings 
ADD COLUMN IF NOT EXISTS cancellation_reason TEXT;

ALTER TABLE bookings 
ADD COLUMN IF NOT EXISTS cancelled_by ENUM('traveller', 'guide', 'admin') DEFAULT NULL;
