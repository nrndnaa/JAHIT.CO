# JahitCo Data Dictionary

Application tables based on migrations through 7 December 2026. Framework cache and queue tables are excluded.

## users

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| user_id | BIGINT UNSIGNED | Unique identifier for the user | PK, NOT NULL, AUTO_INCREMENT |
| u_name | VARCHAR(120) | Account holder name | NOT NULL |
| u_email | VARCHAR(150) | Account email address | NOT NULL, UNIQUE |
| u_password | VARCHAR(255) | Password hash for the account | NOT NULL |
| u_role | ENUM(tailor, customer) | Account role | NOT NULL, DEFAULT customer |
| u_phone | VARCHAR(20) | Account phone number | NOT NULL |
| u_isActive | BOOLEAN | Whether the account is active | NOT NULL, DEFAULT 1 |
| remember_token | VARCHAR(100) | Token used for the remember me feature | NULL |
| u_createdAt | TIMESTAMP | Date and time the users record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| u_updatedAt | TIMESTAMP | Date and time the users record was last updated | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |
| u_tailorFlag | TINYINT | Generated flag that allows only one tailor account | NULL, UNIQUE, GENERATED STORED |

## user_addresses

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| address_id | BIGINT UNSIGNED | Unique identifier for the address | PK, NOT NULL, AUTO_INCREMENT |
| user_id | BIGINT UNSIGNED | Identifier of the associated user | FK → users.user_id, NOT NULL, ON DELETE CASCADE |
| ad_label | VARCHAR(50) | Label for the saved address, such as Home or Office | NULL |
| ad_recipientName | VARCHAR(120) | Name of the delivery recipient | NOT NULL |
| ad_phone | VARCHAR(20) | Contact number of the recipient | NOT NULL |
| ad_line1 | VARCHAR(255) | First line of the delivery address | NOT NULL |
| ad_line2 | VARCHAR(255) | Optional second address line | NULL |
| ad_postcode | VARCHAR(10) | Postal code for the address | NOT NULL |
| ad_city | VARCHAR(80) | City or town of the address | NOT NULL |
| ad_state | VARCHAR(60) | State of the address | NOT NULL |
| ad_isDefault | BOOLEAN | Whether this is the default delivery address | NOT NULL, DEFAULT 0 |
| ad_createdAt | TIMESTAMP | Date and time the user addresses record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| ad_updatedAt | TIMESTAMP | Date and time the user addresses record was last updated | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |
| ad_defaultKey | BIGINT UNSIGNED | Generated key that allows one default address per user | NULL, UNIQUE, GENERATED VIRTUAL |

## shop_profile

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| shop_id | TINYINT UNSIGNED | Unique identifier for the shop | PK, NOT NULL, DEFAULT 1, CHECK shop_id = 1 |
| user_id | BIGINT UNSIGNED | Identifier of the associated user | FK → users.user_id, NOT NULL, UNIQUE |
| sp_shopName | VARCHAR(150) | Name of the tailoring shop | NOT NULL |
| sp_description | TEXT | Description of the shop | NULL |
| sp_location | VARCHAR(255) | Shop location | NULL |
| sp_phone | VARCHAR(20) | Shop contact number | NULL |
| sp_paymentType | ENUM(deposit_or_full, full_only) | Accepted payment arrangement | NOT NULL, DEFAULT deposit_or_full |
| sp_paymentMethod | ENUM(cash, qr, both) | Accepted payment method | NOT NULL, DEFAULT both |
| sp_qrImage | VARCHAR(255) | Path to the shop payment QR image | NULL |
| sp_bankName | VARCHAR(80) | Name of the shop bank | NULL |
| sp_bankAccount | VARCHAR(40) | Shop bank account number | NULL |
| sp_depositPercentage | DECIMAL(5,2) | Default deposit percentage | NULL |
| sp_fabricWaitDays | TINYINT UNSIGNED | Number of days allowed for fabric delivery | NOT NULL, DEFAULT 7 |
| sp_profileCompleted | BOOLEAN | Whether required shop profile details are complete | NOT NULL, DEFAULT 0 |
| sp_updatedAt | TIMESTAMP | Date and time the shop profile record was last updated | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |

## services

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| service_id | BIGINT UNSIGNED | Unique identifier for the service | PK, NOT NULL, AUTO_INCREMENT |
| sr_serviceName | VARCHAR(120) | Name of the tailoring service | NOT NULL |
| sr_description | TEXT | Description of the service | NULL |
| sr_duration | SMALLINT UNSIGNED | Estimated service duration in days | NULL |
| sr_startPrice | DECIMAL(10,2) | Starting price for the service | NULL |
| sr_isActive | BOOLEAN | Whether the service is available for new bookings | NOT NULL, DEFAULT 1 |
| sr_createdAt | TIMESTAMP | Date and time the services record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| sr_referencePhoto | VARCHAR(255) | Path to the service reference photo | NULL |

## service_portfolio_photos

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| photo_id | BIGINT UNSIGNED | Unique identifier for the photo | PK, NOT NULL, AUTO_INCREMENT |
| service_id | BIGINT UNSIGNED | Identifier of the associated service | FK → services.service_id, NOT NULL, ON DELETE CASCADE |
| photo_path | VARCHAR(255) | Path to the portfolio image | NOT NULL |
| sort_order | SMALLINT UNSIGNED | Display position of the portfolio image | NOT NULL, DEFAULT 0 |
| created_at | TIMESTAMP | Date and time the service portfolio photos record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |

## addons

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| addon_id | BIGINT UNSIGNED | Unique identifier for the addon | PK, NOT NULL, AUTO_INCREMENT |
| ao_name | VARCHAR(255) | Name of the add-on | NOT NULL |
| ao_description | TEXT | Description of the add-on | NULL |
| ao_price | DECIMAL(10,2) | Price of the add-on | NOT NULL, DEFAULT 0 |
| ao_isActive | BOOLEAN | Whether the add-on is available | NOT NULL, DEFAULT 1 |
| created_at | TIMESTAMP | Date and time the addons record was created or submitted | NULL |
| updated_at | TIMESTAMP | Date and time the addons record was last updated | NULL |
| ao_perPiece | BOOLEAN | Whether the add-on price applies per garment | NOT NULL, DEFAULT 0 |

## availability_slots

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| slot_id | BIGINT UNSIGNED | Unique identifier for the slot | PK, NOT NULL, AUTO_INCREMENT |
| s_slotDate | DATE | Date of the available appointment slot | NOT NULL, COMPOSITE UNIQUE (s_slotDate, s_startTime) |
| s_startTime | TIME | Slot start time | NOT NULL, COMPOSITE UNIQUE (s_slotDate, s_startTime) |
| s_endTime | TIME | Slot end time | NOT NULL, CHECK s_endTime > s_startTime |
| s_isBooked | BOOLEAN | Whether the slot is reserved | NOT NULL, DEFAULT 0 |
| s_createdAt | TIMESTAMP | Date and time the availability slots record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |

## bookings

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| booking_id | BIGINT UNSIGNED | Unique identifier for the booking | PK, NOT NULL, AUTO_INCREMENT |
| customer_id | BIGINT UNSIGNED | Identifier of the associated customer | FK → users.user_id, NOT NULL |
| service_id | BIGINT UNSIGNED | Identifier of the associated service | FK → services.service_id, NOT NULL |
| b_style | VARCHAR(150) | Requested clothing style | NULL |
| b_occasion | VARCHAR(150) | Occasion associated with the booking | NULL |
| b_color | VARCHAR(80) | Requested garment colour | NULL |
| b_quantity | TINYINT UNSIGNED | Number of garments requested | NOT NULL, DEFAULT 1 |
| b_notes | TEXT | Additional requirements from the customer | NULL |
| b_referenceImage | VARCHAR(255) | Path to the customer design reference image | NULL |
| b_status | ENUM(pending, approved, rejected, cancelled) | Current booking request status | NOT NULL, DEFAULT pending, INDEX |
| b_rejectionReason | VARCHAR(500) | Reason provided when the booking is rejected | NULL |
| b_respondedAt | DATETIME | Date and time the tailor responded | NULL |
| b_createdAt | TIMESTAMP | Date and time the bookings record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| b_updatedAt | TIMESTAMP | Date and time the bookings record was last updated | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |
| b_requestedCompletion | DATE | Completion date requested by the customer | NULL |

## booking_addons

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| booking_addon_id | BIGINT UNSIGNED | Unique identifier for the booking addon | PK, NOT NULL, AUTO_INCREMENT |
| booking_id | BIGINT UNSIGNED | Identifier of the associated booking | FK → bookings.booking_id, NOT NULL, ON DELETE CASCADE |
| addon_id | BIGINT UNSIGNED | Identifier of the associated addon | FK → addons.addon_id, NULL, ON DELETE SET NULL |
| ba_name | VARCHAR(255) | Add-on name recorded at booking time | NOT NULL |
| ba_price | DECIMAL(10,2) | Add-on price recorded at booking time | NOT NULL, DEFAULT 0 |
| ba_quantity | INT UNSIGNED | Quantity of the add-on for the booking | NOT NULL, DEFAULT 1 |
| created_at | TIMESTAMP | Date and time the booking addons record was created or submitted | NULL |
| updated_at | TIMESTAMP | Date and time the booking addons record was last updated | NULL |

## orders

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| order_id | BIGINT UNSIGNED | Unique identifier for the order | PK, NOT NULL, AUTO_INCREMENT |
| booking_id | BIGINT UNSIGNED | Identifier of the associated booking | FK → bookings.booking_id, NOT NULL, UNIQUE |
| o_orderNumber | VARCHAR(20) | Unique order reference number | NOT NULL, UNIQUE |
| o_status | ENUM(awaiting_fabric_choice, awaiting_fabric, fabric_received, in_progress, finished, awaiting_collection, completed, cancelled) | Current stage of the order | NOT NULL, DEFAULT awaiting_fabric_choice, INDEX |
| o_cancelReason | VARCHAR(255) | Reason for cancelling the order | NULL |
| o_totalPrice | DECIMAL(10,2) | Total agreed order price | NOT NULL |
| o_depositAmount | DECIMAL(10,2) | Required deposit amount | NULL, CHECK NULL or < o_totalPrice |
| o_amountPaid | DECIMAL(10,2) | Total confirmed amount paid | NOT NULL, DEFAULT 0 |
| o_paymentOption | ENUM(deposit, full) | Selected deposit or full payment option | NULL |
| o_paymentStatus | ENUM(unpaid, deposit_paid, fully_paid) | Current payment status of the order | NOT NULL, DEFAULT unpaid |
| o_expectedCompletion | DATE | Current expected completion date | NULL |
| o_originalCompletion | DATE | Original expected completion date | NULL |
| o_isDelayed | BOOLEAN | Whether the order has been delayed | NOT NULL, DEFAULT 0 |
| o_delayCount | TINYINT UNSIGNED | Number of recorded delays | NOT NULL, DEFAULT 0 |
| o_finishedAt | DATETIME | Date and time tailoring was marked finished | NULL |
| o_completedAt | DATETIME | Date and time receipt was confirmed | NULL |
| o_createdAt | TIMESTAMP | Date and time the orders record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| o_updatedAt | TIMESTAMP | Date and time the orders record was last updated | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |

## order_fabric

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| fabric_id | BIGINT UNSIGNED | Unique identifier for the fabric | PK, NOT NULL, AUTO_INCREMENT |
| order_id | BIGINT UNSIGNED | Identifier of the associated order | FK → orders.order_id, NOT NULL, UNIQUE, ON DELETE CASCADE |
| f_fabricOption | ENUM(tailor_fabric, self_bring, post) | Selected method of supplying fabric | NOT NULL |
| f_trackingNum | VARCHAR(60) | Courier tracking number for the fabric | NULL |
| f_courierName | VARCHAR(60) | Name of the fabric courier | NULL |
| f_measurementType | ENUM(visit_shop, sample_garment) | Selected measurement arrangement | NOT NULL |
| f_sampleGarmentSent | BOOLEAN | Whether the sample garment has been sent | NOT NULL, DEFAULT 0 |
| f_deadline | DATETIME | Deadline for receiving fabric | NULL |
| f_receivedAt | DATETIME | Date and time the fabric was received | NULL |
| f_createdAt | TIMESTAMP | Date and time the order fabric record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |

## appointments

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| appointment_id | BIGINT UNSIGNED | Unique identifier for the appointment | PK, NOT NULL, AUTO_INCREMENT |
| order_id | BIGINT UNSIGNED | Identifier of the associated order | FK → orders.order_id, NOT NULL, ON DELETE CASCADE, COMPOSITE UNIQUE (order_id, ap_purpose) |
| slot_id | BIGINT UNSIGNED | Identifier of the associated slot | FK → availability_slots.slot_id, NOT NULL, UNIQUE |
| ap_purpose | ENUM(fabric_measurement, pickup) | Purpose of the appointment | NOT NULL, COMPOSITE UNIQUE (order_id, ap_purpose) |
| ap_status | ENUM(booked, attended, missed, cancelled) | Current appointment status | NOT NULL, DEFAULT booked |
| ap_createdAt | TIMESTAMP | Date and time the appointments record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |

## measurements

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| measurement_id | BIGINT UNSIGNED | Unique identifier for the measurement | PK, NOT NULL, AUTO_INCREMENT |
| order_id | BIGINT UNSIGNED | Identifier of the associated order | FK → orders.order_id, NOT NULL, UNIQUE, ON DELETE CASCADE |
| m_chest | DECIMAL(5,1) | Chest circumference in the selected unit | NULL |
| m_waist | DECIMAL(5,1) | Waist circumference in the selected unit | NULL |
| m_hips | DECIMAL(5,1) | Hip circumference in the selected unit | NULL |
| m_sleeveLength | DECIMAL(5,1) | Sleeve length in the selected unit | NULL |
| m_shoulder | DECIMAL(5,1) | Shoulder width in the selected unit | NULL |
| m_armhole | DECIMAL(5,1) | Armhole measurement in the selected unit | NULL |
| m_dressLength | DECIMAL(5,1) | Garment length in the selected unit | NULL |
| m_unit | ENUM(cm, inch) | Unit used for the measurements | NOT NULL, DEFAULT cm |
| m_notes | VARCHAR(255) | Additional measurement notes | NULL |
| m_takenAt | DATETIME | Date and time measurements were taken | NULL |
| m_updatedAt | TIMESTAMP | Date and time the measurements record was last updated | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |

## payments

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| payment_id | BIGINT UNSIGNED | Unique identifier for the payment | PK, NOT NULL, AUTO_INCREMENT |
| order_id | BIGINT UNSIGNED | Identifier of the associated order | FK → orders.order_id, NOT NULL, ON DELETE CASCADE |
| p_splitType | ENUM(deposit, balance, full, postage) | Payment portion or charge being paid | NOT NULL |
| p_paymentMethod | ENUM(cash, qr) | Method used to make the payment | NOT NULL |
| p_amountPaid | DECIMAL(10,2) | Amount submitted for this payment | NOT NULL |
| p_receiptPath | VARCHAR(255) | Path to the uploaded payment receipt | NULL |
| p_status | ENUM(pending, confirmed, rejected) | Review status of the payment | NOT NULL, DEFAULT pending, INDEX |
| p_rejectReason | VARCHAR(255) | Reason the payment was rejected | NULL |
| p_paidAt | TIMESTAMP | Date and time the payment was submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| p_confirmedAt | DATETIME | Date and time the payment was confirmed | NULL |

## order_collection

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| collection_id | BIGINT UNSIGNED | Unique identifier for the collection | PK, NOT NULL, AUTO_INCREMENT |
| order_id | BIGINT UNSIGNED | Identifier of the associated order | FK → orders.order_id, NOT NULL, UNIQUE, ON DELETE CASCADE |
| oc_method | ENUM(self_pickup, post) | Selected pickup or postal delivery method | NOT NULL |
| appointment_id | BIGINT UNSIGNED | Identifier of the associated appointment | FK → appointments.appointment_id, NULL |
| address_id | BIGINT UNSIGNED | Identifier of the associated address | FK → user_addresses.address_id, NULL, ON DELETE SET NULL |
| oc_recipientName | VARCHAR(120) | Name of the delivery recipient | NULL |
| oc_recipientPhone | VARCHAR(20) | Contact number of the delivery recipient | NULL |
| oc_shippingAddress | VARCHAR(500) | Address snapshot for delivery | NULL |
| oc_trackingNum | VARCHAR(60) | Courier tracking number for the finished order | NULL |
| oc_courierName | VARCHAR(60) | Name of the delivery courier | NULL |
| oc_confirmedAt | DATETIME | Date and time receipt was confirmed | NULL |
| oc_createdAt | TIMESTAMP | Date and time the order collection record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| oc_postageFee | DECIMAL(10,2) | Courier postage charge | NULL |

## order_status_history

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| history_id | BIGINT UNSIGNED | Unique identifier for the history | PK, NOT NULL, AUTO_INCREMENT |
| order_id | BIGINT UNSIGNED | Identifier of the associated order | FK → orders.order_id, NOT NULL, ON DELETE CASCADE, COMPOSITE INDEX (order_id, osh_createdAt) |
| osh_status | VARCHAR(30) | Order status recorded in this history entry | NOT NULL |
| osh_note | VARCHAR(255) | Note describing the status change | NULL |
| osh_changedBy | BIGINT UNSIGNED | User who changed the status, or NULL for the system | FK → users.user_id, NULL |
| osh_createdAt | TIMESTAMP | Date and time the order status history record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP, COMPOSITE INDEX (order_id, osh_createdAt) |

## messages

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| message_id | BIGINT UNSIGNED | Unique identifier for the message | PK, NOT NULL, AUTO_INCREMENT |
| booking_id | BIGINT UNSIGNED | Identifier of the associated booking | FK → bookings.booking_id, NOT NULL, ON DELETE CASCADE, COMPOSITE INDEX (booking_id, msg_sendAt) |
| sender_id | BIGINT UNSIGNED | Identifier of the associated sender | FK → users.user_id, NOT NULL |
| msg_content | TEXT | Text of the message | NULL |
| msg_attachment | VARCHAR(255) | Path to the message attachment | NULL |
| msg_readAt | DATETIME | Date and time the message was read | NULL |
| msg_sendAt | TIMESTAMP | Date and time the message was sent | NOT NULL, DEFAULT CURRENT_TIMESTAMP, COMPOSITE INDEX (booking_id, msg_sendAt) |

## announcements

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| announcement_id | BIGINT UNSIGNED | Unique identifier for the announcement | PK, NOT NULL, AUTO_INCREMENT |
| a_title | VARCHAR(150) | Announcement title | NOT NULL |
| a_details | TEXT | Announcement content | NOT NULL |
| a_isActive | BOOLEAN | Whether the announcement is visible | NOT NULL, DEFAULT 1 |
| a_createdAt | TIMESTAMP | Date and time the announcements record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |
| a_updatedAt | TIMESTAMP | Date and time the announcements record was last updated | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP |

## notifications

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| notification_id | BIGINT UNSIGNED | Unique identifier for the notification | PK, NOT NULL, AUTO_INCREMENT |
| user_id | BIGINT UNSIGNED | Identifier of the associated user | FK → users.user_id, NOT NULL, ON DELETE CASCADE, COMPOSITE INDEX (user_id, n_isRead) |
| booking_id | BIGINT UNSIGNED | Identifier of the associated booking | FK → bookings.booking_id, NULL, ON DELETE CASCADE |
| order_id | BIGINT UNSIGNED | Identifier of the associated order | FK → orders.order_id, NULL, ON DELETE CASCADE |
| n_title | VARCHAR(150) | Notification title | NOT NULL |
| n_message | VARCHAR(255) | Notification message | NULL |
| n_isRead | BOOLEAN | Whether the notification has been read | NOT NULL, DEFAULT 0, COMPOSITE INDEX (user_id, n_isRead) |
| n_createdAt | TIMESTAMP | Date and time the notifications record was created or submitted | NOT NULL, DEFAULT CURRENT_TIMESTAMP |

## phone_otps

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Unique identifier for the record | PK, NOT NULL, AUTO_INCREMENT |
| phone | VARCHAR(255) | Phone number associated with the verification code | NOT NULL, INDEX |
| code_hash | VARCHAR(255) | Hash of the verification code | NOT NULL |
| attempts | TINYINT UNSIGNED | Number of verification attempts | NOT NULL, DEFAULT 0 |
| expires_at | TIMESTAMP | Date and time the verification code expires | NOT NULL |
| verified_at | TIMESTAMP | Date and time the code was verified | NULL |
| created_at | TIMESTAMP | Date and time the phone otps record was created or submitted | NULL |
| updated_at | TIMESTAMP | Date and time the phone otps record was last updated | NULL |

## sessions

| Field Name | Data Type | Description | Constraint |
| --- | --- | --- | --- |
| id | VARCHAR(255) | Unique identifier for the record | PK, NOT NULL |
| user_id | BIGINT UNSIGNED | Identifier of the associated user | NULL, INDEX |
| ip_address | VARCHAR(45) | IP address associated with the session | NULL |
| user_agent | TEXT | Browser or device information | NULL |
| payload | LONGTEXT | Stored session data | NOT NULL |
| last_activity | INT | Last session activity time as a Unix timestamp | NOT NULL, INDEX |
