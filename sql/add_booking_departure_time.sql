-- Run this once if your existing database already has the bookings table.
ALTER TABLE bookings ADD COLUMN departure_time TIME DEFAULT NULL AFTER travel_date;
