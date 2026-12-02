USE cedaractive;

-- Iron County venue locations verified via OpenStreetMap in December 2026.
INSERT INTO locations (name,address,latitude,longitude) VALUES
('Ann J. Gardner Canyon Park','Cedar City, Iron County, Utah',37.6760685,-113.0532905),
('Canyon View High School','Cedar City, Iron County, Utah',37.7143138,-113.0636822),
('Cedar Ridge Golf Course','Cedar City, Iron County, Utah',37.6893929,-113.0550072),
('Cedar City Aquatic Center','Cedar City, Iron County, Utah',37.6605278,-113.0878701),
('Southern Utah University','Cedar City, Iron County, Utah',37.6748541,-113.0731048);

INSERT INTO sports_events (sport,location_id,event_date,event_time,max_players,participant_count)
SELECT 'Basketball',location_id,CURDATE()+INTERVAL 7 DAY,'17:00:00',10,0 FROM locations WHERE name='Canyon View High School';
INSERT INTO sports_events (sport,location_id,event_date,event_time,max_players,participant_count)
SELECT 'Soccer',location_id,CURDATE()+INTERVAL 8 DAY,'18:00:00',14,0 FROM locations WHERE name='Ann J. Gardner Canyon Park';
INSERT INTO sports_events (sport,location_id,event_date,event_time,max_players,participant_count)
SELECT 'Tennis',location_id,CURDATE()+INTERVAL 9 DAY,'16:00:00',4,0 FROM locations WHERE name='Southern Utah University';
INSERT INTO sports_events (sport,location_id,event_date,event_time,max_players,participant_count)
SELECT 'Golf',location_id,CURDATE()+INTERVAL 10 DAY,'09:00:00',4,0 FROM locations WHERE name='Cedar Ridge Golf Course';
