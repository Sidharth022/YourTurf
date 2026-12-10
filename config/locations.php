<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Built-in India States / UTs & Major Cities Fallback Dataset
    |--------------------------------------------------------------------------
    | Used automatically when no external location API key/provider is active,
    | or as an offline resilient fallback if an external API call fails.
    | ISO2 codes align with standard India state codes (CountryStateCity API).
    */
    'india_states' => [
        ['code' => 'AN', 'name' => 'Andaman and Nicobar Islands', 'cities' => ['Port Blair', 'Bamboo Flat', 'Garacharma', 'Prothrapur']],
        ['code' => 'AP', 'name' => 'Andhra Pradesh', 'cities' => ['Visakhapatnam', 'Vijayawada', 'Guntur', 'Nellore', 'Kurnool', 'Rajahmundry', 'Tirupati', 'Kakinada', 'Kadapa', 'Anantapur', 'Eluru', 'Ongole', 'Vizianagaram', 'Machilipatnam']],
        ['code' => 'AR', 'name' => 'Arunachal Pradesh', 'cities' => ['Itanagar', 'Naharlagun', 'Pasighat', 'Tawang', 'Ziro', 'Bomdila', 'Tezu']],
        ['code' => 'AS', 'name' => 'Assam', 'cities' => ['Guwahati', 'Silchar', 'Dibrugarh', 'Jorhat', 'Nagaon', 'Tinsukia', 'Tezpur', 'Bongaigaon', 'Sivasagar', 'Karimganj']],
        ['code' => 'BR', 'name' => 'Bihar', 'cities' => ['Patna', 'Gaya', 'Bhagalpur', 'Muzaffarpur', 'Darbhanga', 'Purnia', 'Arrah', 'Begusarai', 'Katihar', 'Munger', 'Chhapra', 'Saharsa', 'Sasaram', 'Hajipur']],
        ['code' => 'CH', 'name' => 'Chandigarh', 'cities' => ['Chandigarh']],
        ['code' => 'CT', 'name' => 'Chhattisgarh', 'cities' => ['Raipur', 'Bhilai', 'Bilaspur', 'Korba', 'Durg', 'Rajnandgaon', 'Jagdalpur', 'Raigarh', 'Ambikapur']],
        ['code' => 'DN', 'name' => 'Dadra and Nagar Haveli and Daman and Diu', 'cities' => ['Silvassa', 'Daman', 'Diu', 'Amli']],
        ['code' => 'DL', 'name' => 'Delhi', 'cities' => ['New Delhi', 'Delhi', 'Dwarka', 'Rohini', 'Saket', 'Vasant Kunj', 'Pitampura', 'Janakpuri', 'Karol Bagh', 'Lajpat Nagar', 'Mayur Vihar']],
        ['code' => 'GA', 'name' => 'Goa', 'cities' => ['Panaji', 'Margao', 'Vasco da Gama', 'Mapusa', 'Ponda', 'Calangute', 'Porvorim']],
        ['code' => 'GJ', 'name' => 'Gujarat', 'cities' => ['Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Bhavnagar', 'Jamnagar', 'Junagadh', 'Gandhinagar', 'Anand', 'Navsari', 'Morbi', 'Nadiad', 'Surendranagar', 'Bharuch', 'Mehsana', 'Bhuj', 'Porbandar', 'Vapi', 'Valsad', 'Palanpur', 'Godhra', 'Gandhidham', 'Veraval']],
        ['code' => 'HR', 'name' => 'Haryana', 'cities' => ['Gurugram', 'Faridabad', 'Panipat', 'Ambala', 'Yamunanagar', 'Rohtak', 'Hisar', 'Karnal', 'Sonipat', 'Panchkula', 'Bhiwani', 'Sirsa', 'Bahadurgarh', 'Rewari']],
        ['code' => 'HP', 'name' => 'Himachal Pradesh', 'cities' => ['Shimla', 'Dharamshala', 'Solan', 'Mandi', 'Palampur', 'Baddi', 'Kullu', 'Manali', 'Hamirpur', 'Una', 'Kangra']],
        ['code' => 'JK', 'name' => 'Jammu and Kashmir', 'cities' => ['Srinagar', 'Jammu', 'Anantnag', 'Baramulla', 'Udhampur', 'Kathua', 'Sopore', 'Rajouri']],
        ['code' => 'JH', 'name' => 'Jharkhand', 'cities' => ['Ranchi', 'Jamshedpur', 'Dhanbad', 'Bokaro Steel City', 'Deoghar', 'Hazaribagh', 'Giridih', 'Phusro', 'Ramgarh']],
        ['code' => 'KA', 'name' => 'Karnataka', 'cities' => ['Bengaluru', 'Mysuru', 'Hubballi', 'Dharwad', 'Mangaluru', 'Belagavi', 'Kalaburagi', 'Davanagere', 'Ballari', 'Vijayapura', 'Shivamogga', 'Tumakuru', 'Udupi', 'Manipal', 'Hassan']],
        ['code' => 'KL', 'name' => 'Kerala', 'cities' => ['Kochi', 'Thiruvananthapuram', 'Kozhikode', 'Thrissur', 'Kollam', 'Alappuzha', 'Palakkad', 'Malappuram', 'Kannur', 'Kottayam', 'Ernakulam', 'Manjeri', 'Thalassery']],
        ['code' => 'LA', 'name' => 'Ladakh', 'cities' => ['Leh', 'Kargil']],
        ['code' => 'LD', 'name' => 'Lakshadweep', 'cities' => ['Kavaratti', 'Agatti', 'Minicoy']],
        ['code' => 'MP', 'name' => 'Madhya Pradesh', 'cities' => ['Indore', 'Bhopal', 'Jabalpur', 'Gwalior', 'Ujjain', 'Sagar', 'Dewas', 'Satna', 'Ratlam', 'Rewa', 'Singrauli', 'Burhanpur', 'Khandwa', 'Katni', 'Chhindwara']],
        ['code' => 'MH', 'name' => 'Maharashtra', 'cities' => ['Mumbai', 'Pune', 'Nagpur', 'Thane', 'Nashik', 'Chhatrapati Sambhajinagar', 'Solapur', 'Kolhapur', 'Amravati', 'Navi Mumbai', 'Kalyan', 'Vasai-Virar', 'Sangli', 'Malegaon', 'Jalgaon', 'Akola', 'Latur', 'Ahilyanagar', 'Panvel', 'Satara', 'Chandrapur']],
        ['code' => 'MN', 'name' => 'Manipur', 'cities' => ['Imphal', 'Thoubal', 'Bishnupur', 'Churachandpur', 'Kakching']],
        ['code' => 'ML', 'name' => 'Meghalaya', 'cities' => ['Shillong', 'Tura', 'Jowai', 'Nongpoh', 'Nongstoin']],
        ['code' => 'MZ', 'name' => 'Mizoram', 'cities' => ['Aizawl', 'Lunglei', 'Saiha', 'Champhai', 'Kolasib']],
        ['code' => 'NL', 'name' => 'Nagaland', 'cities' => ['Dimapur', 'Kohima', 'Mokokchung', 'Tuensang', 'Wokha']],
        ['code' => 'OR', 'name' => 'Odisha', 'cities' => ['Bhubaneswar', 'Cuttack', 'Rourkela', 'Berhampur', 'Sambalpur', 'Puri', 'Balasore', 'Bhadrak', 'Baripada', 'Jharsuguda']],
        ['code' => 'PY', 'name' => 'Puducherry', 'cities' => ['Puducherry', 'Karaikal', 'Yanam', 'Mahe']],
        ['code' => 'PB', 'name' => 'Punjab', 'cities' => ['Ludhiana', 'Amritsar', 'Jalandhar', 'Patiala', 'Bathinda', 'Mohali', 'Hoshiarpur', 'Pathankot', 'Moga', 'Batala', 'Abohar', 'Khanna', 'Phagwara', 'Zirakpur']],
        ['code' => 'RJ', 'name' => 'Rajasthan', 'cities' => ['Jaipur', 'Jodhpur', 'Kota', 'Bikaner', 'Ajmer', 'Udaipur', 'Bhilwara', 'Alwar', 'Sikar', 'Bharatpur', 'Pali', 'Sri Ganganagar', 'Kishangarh', 'Beawar']],
        ['code' => 'SK', 'name' => 'Sikkim', 'cities' => ['Gangtok', 'Namchi', 'Gyalshing', 'Mangan', 'Rangpo']],
        ['code' => 'TN', 'name' => 'Tamil Nadu', 'cities' => ['Chennai', 'Coimbatore', 'Madurai', 'Tiruchirappalli', 'Salem', 'Tirunelveli', 'Erode', 'Vellore', 'Thoothukudi', 'Dindigul', 'Thanjavur', 'Hosur', 'Nagercoil', 'Tiruppur', 'Kanchipuram', 'Karur']],
        ['code' => 'TG', 'name' => 'Telangana', 'cities' => ['Hyderabad', 'Warangal', 'Nizamabad', 'Khammam', 'Karimnagar', 'Ramagundam', 'Mahbubnagar', 'Nalgonda', 'Adilabad', 'Secunderabad', 'Suryapet']],
        ['code' => 'TR', 'name' => 'Tripura', 'cities' => ['Agartala', 'Udaipur', 'Dharmanagar', 'Kailashahar', 'Belonia']],
        ['code' => 'UP', 'name' => 'Uttar Pradesh', 'cities' => ['Lucknow', 'Kanpur', 'Noida', 'Greater Noida', 'Ghaziabad', 'Agra', 'Varanasi', 'Meerut', 'Prayagraj', 'Bareilly', 'Aligarh', 'Moradabad', 'Saharanpur', 'Gorakhpur', 'Jhansi', 'Mathura', 'Ayodhya', 'Firozabad', 'Muzaffarnagar']],
        ['code' => 'UT', 'name' => 'Uttarakhand', 'cities' => ['Dehradun', 'Haridwar', 'Roorkee', 'Haldwani', 'Rudrapur', 'Kashipur', 'Rishikesh', 'Nainital']],
        ['code' => 'WB', 'name' => 'West Bengal', 'cities' => ['Kolkata', 'Howrah', 'Siliguri', 'Durgapur', 'Asansol', 'Kharagpur', 'Bardhaman', 'Malda', 'Baharampur', 'Haldia', 'Darjeeling', 'Kalyani', 'Serampore']],
    ],
];
