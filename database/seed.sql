USE cedaractive;
-- Run once on a fresh development database. Synthetic locations, not verified venues.
INSERT INTO locations (name,address,latitude,longitude) VALUES ('Demo Location A','Cedar City, Utah',37.6775,-113.0619),('Demo Location B','Cedar City, Utah',37.685,-113.070);
INSERT INTO sports_events (sport,location_id,event_date,event_time,max_players)
SELECT 'Basketball',location_id,CURDATE()+INTERVAL 7 DAY,'17:00:00',10 FROM locations WHERE name='Demo Location A';
INSERT INTO sports_events (sport,location_id,event_date,event_time,max_players)
SELECT 'Soccer',location_id,CURDATE()+INTERVAL 8 DAY,'18:00:00',14 FROM locations WHERE name='Demo Location B';
