<?php
// ================= DATABASE =================
$conn = new mysqli("localhost","root","","ghana_data_hub");

$paystack_secret_key = "YOUR_PAYSTACK_SECRET_KEY";
$paystack_public_key = "YOUR_PAYSTACK_PUBLIC_KEY";
$sms_api_key = "YOUR_ARKESEL_API_KEY";

if($conn->connect_error){
    die("Database Error");
}

// ================= VERIFY PAYMENT =================
if(isset($_GET['reference'])){

$reference = $_GET['reference'];

$url = "https://api.paystack.co/transaction/verify/".$reference;

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
"Authorization: Bearer $paystack_secret_key"
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response);

if($result && $result->data->status === "success"){

$name    = $_GET['name'];
$phone   = $_GET['phone'];
$network = $_GET['network'];
$plan    = $_GET['plan'];
$amount  = $_GET['amount'];
$status  = "Paid";

// ============ SEND SMS ============
$message = "Hello $name, your payment of GHS $amount for $plan on $network was successful. Thank you for Ghana Gold Data Hub.";

$sms_url = "https://sms.arkesel.com/api/v2/sms/send";

$sms_data = [
"sender" => "DataHub",
"message" => $message,
"recipients" => [$phone]
];

$ch = curl_init($sms_url);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
"api-key: $sms_api_key",
"Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($sms_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$sms_response = curl_exec($ch);
curl_close($ch);

$sms_status = "Sent";

$stmt = $conn->prepare("
INSERT INTO orders
(name,network,plan,phone,amount,reference,status,sms_status,sms_response)
VALUES (?,?,?,?,?,?,?,?,?)
");

$stmt->bind_param("sssssssss",
$name,$network,$plan,$phone,$amount,$reference,$status,$sms_status,$sms_response);

$stmt->execute();

echo "<h2 style='color:green;text-align:center;'>Payment Verified & Saved Successfully</h2>";

}
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Ghana Gold Data Hub</title>
<script src="https://js.paystack.co/v1/inline.js"></script>
<style>
body{
font-family:Arial;
background:linear-gradient(to right,#0f0c29,#1e1b4b,#000);
color:white;
text-align:center;
}
.box{
background:#111827;
padding:20px;
margin:20px auto;
width:400px;
border-radius:10px;
box-shadow:0 0 20px gold;
}
input,select{
width:100%;
padding:10px;
margin:8px 0;
border:none;
border-radius:5px;
}
button{
background:gold;
padding:10px;
border:none;
width:100%;
font-weight:bold;
cursor:pointer;
}
table{
width:90%;
margin:auto;
border-collapse:collapse;
margin-top:20px;
}
th,td{
border:1px solid #555;
padding:8px;
}
</style>
</head>
<body>

<h1>🇬🇭 GHANA GOLD DATA HUB 💎</h1>

<div class="box">
<h2>Buy Data</h2>

<input type="text" id="name" placeholder="Full Name">
<input type="text" id="phone" placeholder="Phone Number">

<select id="network">
<option>MTN Ghana</option>
<option>Telecel Ghana</option>
<option>AirtelTigo Ghana</option>
</select>

<select id="plan">
<option value="5">1GB - GHS 5</option>
<option value="10">2GB - GHS 10</option>
<option value="20">5GB - GHS 20</option>
</select>

<button onclick="payNow()">Pay with MoMo</button>
</div>

<script>
function payNow(){

let name=document.getElementById("name").value;
let phone=document.getElementById("phone").value;
let network=document.getElementById("network").value;
let plan=document.getElementById("plan");
let amount=plan.value;
let planText=plan.options[plan.selectedIndex].text;

let fakeEmail = name.replace(/\s+/g,'') + "@ghanadatahub.com";

let handler = PaystackPop.setup({
key: "<?php echo $paystack_public_key; ?>",
email: fakeEmail,
amount: amount * 100,
currency: "GHS",
callback: function(response){
window.location =
"?reference="+response.reference+
"&name="+name+
"&phone="+phone+
"&network="+network+
"&plan="+planText+
"&amount="+amount;
}
});
handler.openIframe();
}
</script>

<hr>

<h2>📊 Sales Analytics Dashboard</h2>

<?php
$totalSales = $conn->query("SELECT SUM(amount) as total FROM orders WHERE status='Paid'")->fetch_assoc()['total'] ?? 0;
$totalOrders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
?>

<p>Total Revenue: GHS <?php echo $totalSales; ?></p>
<p>Total Orders: <?php echo $totalOrders; ?></p>

<table>
<tr>
<th>Name</th>
<th>Network</th>
<th>Plan</th>
<th>Amount</th>
<th>Status</th>
<th>SMS</th>
</tr>

<?php
$result = $conn->query("SELECT * FROM orders ORDER BY id DESC LIMIT 10");
while($row = $result->fetch_assoc()){
echo "<tr>
<td>{$row['name']}</td>
<td>{$row['network']}</td>
<td>{$row['plan']}</td>
<td>{$row['amount']}</td>
<td>{$row['status']}</td>
<td>{$row['sms_status']}</td>
</tr>";
}
?>
</table>

</body>
</html>